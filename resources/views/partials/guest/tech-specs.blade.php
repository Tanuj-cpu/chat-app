@php
    $techItems = [
        [
            'title' => 'SISTEMA DE AMORTIGUACIÓN',
            'desc' => 'Cápsulas de aire comprimido que devuelven el 90% de la energía en cada impacto.',
            'img' => '[Detalle Técnico]',
            'reverse' => false,
        ],
        [
            'title' => 'DISEÑO AERODINÁMICO',
            'desc' => 'Fibra de polímero ultraligero moldeado para reducir la resistencia al viento.',
            'img' => '[Corte Lateral]',
            'reverse' => true,
        ],
    ];
@endphp

<section class="tech-specs">
    @foreach ($techItems as $item)
        <div class="tech-item {{ $item['reverse'] ? 'reverse' : '' }}">
            <div class="tech-text">
                <h2>{{ $item['title'] }}</h2>
                <p>{{ $item['desc'] }}</p>
            </div>
            <div class="tech-img">{{ $item['img'] }}</div>
        </div>
    @endforeach
</section>