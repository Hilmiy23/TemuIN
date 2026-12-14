<label class="label" for="report-status">Status laporan</label>
<div class="flex flex-wrap gap-2">
    <select id="report-status" class="field flex-1 basis-60" name="status" @error('status') aria-invalid="true" aria-describedby="status-error" @enderror>
        <option value="open" @selected($item->isOpen())>Terbuka</option>
        <option value="resolved" @selected($item->status === 'resolved')>{{ $item->isLost() ? 'Tandai sudah ditemukan' : 'Selesai' }}</option>
        <option value="closed" @selected($item->status === 'closed')>Ditutup</option>
    </select>
    <button class="btn btn-outline">Simpan status</button>
</div>
<x-field-error name="status" />
