@php
    $features = [
        ['title' => 'AGARRE', 'desc' => 'Tecnología de tracción adaptativa.'],
        ['title' => 'PESO', 'desc' => 'Estructura de fibra de carbono.'],
        ['title' => 'ENERGÍA', 'desc' => 'Retorno explosivo en cada paso.'],
    ];
@endphp

<section class="features">
    @foreach ($features as $feature)
        <div class="feature-card">
            <h3>{{ $feature['title'] }}</h3>
            <p>{{ $feature['desc'] }}</p>
        </div>
    @endforeach
</section>