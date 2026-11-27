<textarea name="description" rows="5" data-finance-description class="summernote w-full rounded-lg border-gray-300" aria-label="Deskripsi transaksi">{{ old('description', $description ?? '') }}</textarea>
<p class="mt-1 text-xs text-gray-500">Isi teks, sisipkan tautan, atau unggah gambar melalui toolbar editor.</p>
@error('description')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
