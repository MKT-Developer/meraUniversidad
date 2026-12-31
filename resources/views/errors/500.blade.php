@extends('layouts.error', [
    'code' => '500',
    'art' => 'enchufe',
    'title' => 'Algo falló de nuestro lado',
    'message' => 'No es por algo que hayas hecho. Espera un momento y vuelve a intentarlo.',
    'note' => 'Hora del error: '.now()->timezone(config('mera.display_timezone'))->format('d/m/Y H:i').'. Si sigue pasando, avisa al área de Capacitación con esta hora y lo que estabas haciendo.',
    'actions' => [
        ['label' => 'Intentar de nuevo', 'url' => \App\Support\ErrorPage::retryUrl()],
        ['label' => 'Ir al inicio', 'url' => url('/')],
    ],
])
