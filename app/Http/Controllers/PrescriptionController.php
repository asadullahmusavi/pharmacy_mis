<?php

namespace App\Http\Controllers;

use App\Services\Catalog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class PrescriptionController
{
    private function records()
    {
        abort_unless(auth()->user()->manager(), 403);

        return DB::table('prescriptions as r')->join('sales as s', 's.id', '=', 'r.sale_id')
            ->select('r.*', 's.sold');
    }

    public function index()
    {
        $records = $this->records()->latest('r.id')->paginate(25);

        return response()->view('prescriptions', compact('records'))->header('Cache-Control', 'private, no-store');
    }

    public function show(int $id)
    {
        $rx = $this->records()->where('r.id', $id)->first();
        abort_unless($rx, 404);
        $items = Catalog::dispensed($rx->sale_id);
        if ($rx->verified_at) {
            $rx->patient_code = Crypt::decryptString($rx->patient_code);
            $rx->prescriber = Crypt::decryptString($rx->prescriber);
            $rx->staff = DB::table('users')->where('id', $rx->verified_by)->value('name');
            $directions = DB::table('prescription_items')->where('prescription_id', $id)->pluck('directions', 'product_id');
            $items = $items->only($directions->keys()->all());
            foreach ($items as $item) {
                $item->directions = Crypt::decryptString($directions[$item->id]);
            }
        }

        return response()->view('prescription', compact('rx', 'items'))->header('Cache-Control', 'private, no-store');
    }

    public function verify(Request $request, int $id)
    {
        $rx = $this->records()->where('r.id', $id)->first();
        abort_unless($rx, 404);
        $items = Catalog::dispensed($rx->sale_id);
        $validator = validator($request->all(), [
            'patient_code' => 'required|string|max:60',
            'prescriber' => 'required|string|max:120',
            'issued' => 'required|date_format:Y-m-d|before_or_equal:'.substr($rx->sold, 0, 10),
            'directions' => 'required|array|max:100',
            'directions.*' => 'nullable|string|max:1000',
            'confirmed' => 'accepted',
        ]);
        if ($validator->fails()) {
            return back()->withErrors($validator);
        }
        $data = $validator->validated();
        $directions = array_filter($data['directions'], fn ($value) => filled($value));
        if (! $directions || array_diff(array_keys($directions), $items->keys()->all())) {
            return back()->withErrors(['directions' => 'Copy the original directions for at least one dispensed item.']);
        }
        DB::transaction(function () use ($data, $id, $directions) {
            $saved = DB::table('prescriptions')->where('id', $id)->whereNull('verified_at')->update([
                'patient_code' => Crypt::encryptString($data['patient_code']),
                'prescriber' => Crypt::encryptString($data['prescriber']),
                'issued' => $data['issued'], 'verified_by' => auth()->id(), 'verified_at' => now(),
            ]);
            abort_unless($saved, 409, 'This copy has already been verified.');
            foreach ($directions as $product => $text) {
                DB::table('prescription_items')->insert([
                    'prescription_id' => $id, 'product_id' => $product, 'directions' => Crypt::encryptString($text),
                ]);
            }
        });

        return redirect('/prescriptions/'.$id);
    }
}
