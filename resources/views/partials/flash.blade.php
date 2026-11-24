@if (session('success'))
    <div class="container flash-wrap">
        <div class="alert alert-success">{{ session('success') }}</div>
    </div>
@endif
@if (session('error'))
    <div class="container flash-wrap">
        <div class="alert alert-error">{{ session('error') }}</div>
    </div>
@endif
@if ($errors->any())
    <div class="container flash-wrap">
        <div class="alert alert-error">
            <strong>Periksa kembali isian berikut:</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </div>
@endif
