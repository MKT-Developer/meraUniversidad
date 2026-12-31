@extends('layouts.error', [
    'code' => $exception->getStatusCode(),
    'art' => 'enchufe',
    'title' => 'El sitio no pudo responder',
    'message' => 'Es un problema temporal de nuestro lado. Espera un momento y vuelve a intentarlo.',
    'note' => 'Hora del error: '.now()->timezone(config('mera.display_timezone'))->format('d/m/Y H:i').'. Si sigue pasando, avisa al área de Capacitación con esta hora y lo que estabas haciendo.',
    'actions' => [
        ['label' => 'Intentar de nuevo', 'url' => \App\Support\ErrorPage::retryUrl()],
        ['label' => 'Ir al inicio', 'url' => url('/')],
    ],
])
