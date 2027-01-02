<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{DB,Hash,Validator};
use Illuminate\Validation\{Rule,ValidationException};

/** Structured, bounded template settings. No arbitrary HTML/CSS or remote image URLs. */
class RxTemplates
{
    public const PRESETS = [
        'classic'=>['label'=>'Classic green','hint'=>'Bilingual header, clinical sidebar and green contact footer.','accent'=>'#168651','secondary'=>'#168651','layout'=>'split','sidebar'=>'left'],
        'dental'=>['label'=>'Dental blue & green','hint'=>'Centred logo, blue heading and green secondary accent.','accent'=>'#0599BE','secondary'=>'#519C40','layout'=>'split','sidebar'=>'left'],
        'clinical'=>['label'=>'Clinical blue','hint'=>'Bold title, ruled clinical column and spacious Rx area.','accent'=>'#008AB0','secondary'=>'#008AB0','layout'=>'stacked','sidebar'=>'left'],
        'clinic'=>['label'=>'Clinic navy','hint'=>'Large bilingual clinic title and navy rules.','accent'=>'#302977','secondary'=>'#B32335','layout'=>'stacked','sidebar'=>'left'],
        'amber'=>['label'=>'Amber letterhead','hint'=>'Warm accent header and full-width writing area.','accent'=>'#B35A08','secondary'=>'#43378F','layout'=>'stacked','sidebar'=>'none'],
    ];
    public const FONTS = [
        'vazirmatn'=>'Vazirmatn / وزیرمتن — app font','lalezar'=>'Lalezar / لاله‌زار — app font',
        'titr_web'=>'Titr / تیتر — FarsiWeb app font','titr'=>'B Titr — legacy PC font',
        'nazanin'=>'B Nazanin — installed on this PC','mitra'=>'B Mitra — installed on this PC',
        'amiri'=>'Amiri — installed on this PC','naskh'=>'Noto Naskh Arabic — installed on this PC',
        'tahoma'=>'Tahoma','arial'=>'Arial','times'=>'Times New Roman','custom'=>'Another installed font',
    ];
    public const TEXT = ['name_en'=>100,'name_fa'=>100,'subtitle_en'=>240,'subtitle_fa'=>240,'address_en'=>180,
        'address_fa'=>180,'phone'=>50,'email'=>100,'registration'=>80,'footer_note'=>220,'watermark_text'=>70,'custom_font'=>60];

    public static function preset(string $key='classic'): array
    {
        abort_unless(isset(self::PRESETS[$key]),404);
        $p=self::PRESETS[$key];
        return ['schema'=>1,'preset'=>$key,'accent'=>$p['accent'],'secondary'=>$p['secondary'],'layout'=>$p['layout'],
            'sidebar'=>$p['sidebar'],'sidebar_width'=>22,'paper'=>'a4','margin'=>10,'title_font'=>'vazirmatn',
            'body_font'=>'vazirmatn','title_size'=>23,'body_size'=>11,'watermark_opacity'=>6,'watermark_logo'=>false,
            'show_logo'=>true,'logo_data'=>null]+array_fill_keys(array_keys(self::TEXT),'');
    }
    public static function rules(): array
    {
        $rules=['preset'=>['required',Rule::in(array_keys(self::PRESETS))],'paper'=>'required|in:a4,a5',
            'layout'=>'required|in:split,stacked','sidebar'=>'required|in:left,right,none',
            'accent'=>['required','regex:/^#[0-9a-fA-F]{6}$/'],'secondary'=>['required','regex:/^#[0-9a-fA-F]{6}$/'],
            'title_font'=>['required',Rule::in(array_keys(self::FONTS))],'body_font'=>['required',Rule::in(array_keys(self::FONTS))],
            'title_size'=>'required|integer|between:16,32','body_size'=>'required|integer|between:9,14',
            'margin'=>'required|integer|between:8,16','sidebar_width'=>'required|integer|between:18,30',
            'watermark_opacity'=>'required|integer|between:0,12','watermark_logo'=>'required|boolean','show_logo'=>'required|boolean'];
        foreach(self::TEXT as $key=>$max) $rules[$key]='nullable|string|max:'.$max;
        $rules['custom_font']=['bail','nullable','string','max:60','regex:/^[\p{L}\p{N} _-]+$/u'];
        return $rules;
    }
    public static function validateDesign(array $input,array $base=[],?UploadedFile $logo=null,bool $remove=false): array
    {
        $preset=is_string($input['preset']??null) && isset(self::PRESETS[$input['preset']]) ? $input['preset'] : 'classic';
        $defaults=self::preset($preset);
        $candidate=array_replace($defaults,array_intersect_key($base,$defaults),array_intersect_key($input,self::rules()));
        // A stale/autofilled optional value must not block a named font, even without JavaScript.
        $usesCustom=in_array('custom',[$candidate['title_font'],$candidate['body_font']],true);
        if(!$usesCustom) $candidate['custom_font']='';
        elseif(is_string($candidate['custom_font'])) $candidate['custom_font']=trim($candidate['custom_font']);
        $data=Validator::make($candidate,self::rules(),[
            'custom_font.string'=>'Enter a single installed font family name, such as B Titr.',
            'custom_font.max'=>'The installed font family name must be 60 characters or fewer.',
            'custom_font.regex'=>'Enter an installed font family name, such as B Titr, not an email address. Use only letters, numbers, spaces, hyphens or underscores.',
        ])->validate();
        foreach(self::TEXT as $key=>$max) $data[$key]=trim($data[$key]??'');
        foreach(['title_size','body_size','margin','sidebar_width','watermark_opacity'] as $key) $data[$key]=(int)$data[$key];
        foreach(['watermark_logo','show_logo'] as $key) $data[$key]=(bool)$data[$key];
        if($usesCustom && $data['custom_font']==='') {
            throw ValidationException::withMessages(['custom_font'=>'Enter the exact name of a font installed on the printing computer, or choose a listed heading and body font.']);
        }
        $data['schema']=1;
        $data['logo_data']=$remove ? null : ($base['logo_data']??null);
        if($logo) {
            Validator::make(['logo'=>$logo],['logo'=>'required|file|image|mimes:png,jpg,jpeg,webp|max:256|dimensions:max_width=1400,max_height=1400'])->validate();
            if(!function_exists('imagecreatefromstring')) throw ValidationException::withMessages(['logo'=>'Enable PHP GD to upload and sanitize logos. Existing saved logos still work.']);
            $image=@imagecreatefromstring(file_get_contents($logo->getRealPath()));
            if(!$image) throw ValidationException::withMessages(['logo'=>'Use a valid PNG, JPEG or WebP logo.']);
            try { imagesavealpha($image,true);ob_start();imagepng($image,null,8);$bytes=ob_get_clean(); }
            finally { imagedestroy($image); }
            if(!$bytes || strlen($bytes)>512000) throw ValidationException::withMessages(['logo'=>'The sanitized logo is too large. Resize it first.']);
            $data['logo_data']='data:image/png;base64,'.base64_encode($bytes);
        }
        return $data;
    }
    public static function find(int $id): object { $row=DB::table('prescription_templates')->find($id);abort_unless($row,404);return $row; }
    public static function design(object $row): array { return json_decode($row->design,true,512,JSON_THROW_ON_ERROR); }
    public static function available() { return DB::table('prescription_templates')->where('is_active',true)->orderByDesc('is_default')->orderBy('name')->get(); }

    public static function save(User $actor,array $input,?int $id=null,?UploadedFile $logo=null): int
    {
        $actor->requirePermission('settings.manage');
        $meta=Validator::make($input,['name'=>'required|string|max:100','version'=>'required|integer|min:0',
            'is_active'=>'required|boolean','is_default'=>'required|boolean','actor_password'=>'required|string',
            'identity_confirmed'=>'accepted','remove_logo'=>'nullable|boolean','source_id'=>'nullable|integer|exists:prescription_templates,id'])->validate();
        if(!Hash::check($meta['actor_password'],$actor->password)) throw ValidationException::withMessages(['actor_password'=>'Your current manager password is incorrect.']);
        // A duplicate reuses only the logo from a server-owned validated source record.
        $baseId=$id ?: ($meta['source_id']??null);
        $base=$baseId ? self::design(self::find((int)$baseId)) : [];
        $design=self::validateDesign($input,$base,$logo,(bool)($meta['remove_logo']??false));
        if($design['name_en']==='' && $design['name_fa']==='') throw ValidationException::withMessages(['name_en'=>'Enter the actual clinic/pharmacy name in at least one language.']);
        return DB::transaction(function() use($actor,$meta,$design,$id) {
            DB::table('document_settings')->where('id',1)->lockForUpdate()->first();
            $actor->refresh()->requirePermission('settings.manage');
            if(!Hash::check($meta['actor_password'],$actor->password)) abort(403);
            $old=$id ? DB::table('prescription_templates')->where('id',$id)->lockForUpdate()->first() : null;
            if($id && (!$old || (int)$old->version!==(int)$meta['version'])) throw ValidationException::withMessages(['version'=>'This template changed in another window. Reload before saving; nothing was overwritten.']);
            $default=(bool)$meta['is_default'];$active=(bool)$meta['is_active'];
            if($default && !$active) throw ValidationException::withMessages(['is_default'=>'An archived template cannot be the default.']);
            if($default) DB::table('prescription_templates')->where('is_default',true)->update(['is_default'=>false]);
            $values=['name'=>trim($meta['name']),'design'=>json_encode($design,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),
                'version'=>$old?$old->version+1:1,'is_active'=>$active,'is_default'=>$default,'updated_by'=>$actor->id,'updated_at'=>now()];
            if($id) DB::table('prescription_templates')->where('id',$id)->update($values);
            else $id=DB::table('prescription_templates')->insertGetId($values+['created_by'=>$actor->id,'created_at'=>now()]);
            Access::audit($actor,null,$old?'rx-template.updated':'rx-template.created',['template_id'=>$id,'version'=>$values['version'],'active'=>$active,'default'=>$default]);
            return $id;
        },3);
    }
    public static function snapshot(?int $id): ?string
    {
        if(!$id) return null;
        $row=DB::table('prescription_templates')->where('id',$id)->where('is_active',true)->sharedLock()->first();
        if(!$row) throw ValidationException::withMessages(['template_id'=>'Choose an active template. This template is no longer active.']);
        return json_encode(['id'=>$row->id,'version'=>$row->version,'name'=>$row->name,'design'=>self::design($row)],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
    }
    public static function fonts(): array { return RxFontAssets::status(); }
    public static function family(string $key,string $custom=''): string
    {
        $font=match($key){
            'lalezar'=>"'RxLalezar'",'titr_web'=>"'RxTitrWeb'",'titr'=>"'RxTitr'",'nazanin'=>"'B Nazanin'",'mitra'=>"'B Mitra'",'amiri'=>"'Amiri'",'naskh'=>"'Noto Naskh Arabic'",
            'tahoma'=>"'Tahoma'",'arial'=>"'Arial'",'times'=>"'Times New Roman'",
            'custom'=>preg_match('/^[\p{L}\p{N} _-]{1,60}$/u',$custom)?"'".$custom."'":"'RxVazirmatn'",default=>"'RxVazirmatn'",
        };
        return $font.", 'RxVazirmatn', Tahoma, Arial, sans-serif";
    }
}
