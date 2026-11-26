<!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Flight Monitor</title>
  @if(data_get($page, 'props.publicView'))
    @php
      $itinerary = data_get($page, 'props.result.itinerary');
      $price = data_get($page, 'props.result.decision.current_brl');
      $route = data_get($itinerary, 'origin_iata').' → '.data_get($itinerary, 'destination_iata');
    @endphp
    <meta name="robots" content="noindex, nofollow">
    <meta property="og:type" content="website">
    <meta property="og:title" content="Oferta de voo: {{ $route }}">
    <meta property="og:description" content="{{ $price !== null ? 'Último preço observado: R$ '.number_format((float) $price, 2, ',', '.').'. ' : '' }}Preço e disponibilidade podem mudar.">
  @endif
  @vite('resources/js/app.js')@inertiaHead
</head>
<body>@inertia</body>
</html>
