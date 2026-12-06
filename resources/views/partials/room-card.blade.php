<article class="type-card room-card">
    <div class="type-media room-photo">
        <img src="{{ $room->photoUrl() }}" alt="{{ $room->name }}, {{ $room->type }} di Kos Grahayana"
             width="800" height="600" loading="lazy" decoding="async">
        <span class="{{ $room->statusClass() }}">{{ $room->statusLabel() }}</span>
    </div>
    <div class="type-body room-body">
        <span class="section-label">{{ $room->code }}</span>
        <h3 class="type-name room-head">{{ $room->type }}</h3>
        <p class="type-price room-price">Rp {{ number_format((float) $room->price, 0, ',', '.') }}<small>/bulan</small></p>
        <ul class="type-list room-facilities">
            @foreach (array_slice($room->facilityList(), 0, 3) as $facility)
                <li>{{ $facility }}</li>
            @endforeach
        </ul>
        <div class="type-actions room-actions">
            <a class="btn btn-outline btn-sm" href="{{ route('rooms.show', $room) }}">Detail</a>
            @if ($room->status === 'tersedia')
                <a class="btn btn-gold btn-sm" href="{{ auth()->check() ? route('reservations.create', $room) : route('login') }}">Ajukan</a>
            @endif
        </div>
    </div>
</article>
