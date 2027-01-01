<label>Unit price (AFN)<input type="number" min="1" name="price" required value="{{ $p->price ?? '' }}"></label>
<label>Reorder at<input type="number" min="0" name="minimum" required value="{{ $p->minimum ?? 10 }}"></label>
<label>Sale policy<select name="restricted"><option value="1">Prescription</option><option value="0" @selected(isset($p) && !$p->restricted)>General</option></select></label>
