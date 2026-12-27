@if ($errors->any())
    <div class="alert-error{{ isset($modal) && $modal ? ' modal-error' : '' }}" role="alert" tabindex="-1"@unless (isset($modal) && $modal) id="formErrorSummary"@endunless>
        <div class="alert-error-title">Periksa kembali isian berikut:</div>
        <ul class="alert-error-list">
            @foreach ($errors->all() as $pesan)
                <li>{{ $pesan }}</li>
            @endforeach
        </ul>
    </div>
@endif
