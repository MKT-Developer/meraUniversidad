@extends('layouts.error', [
    'code' => '429',
    'art' => 'reloj',
    'title' => 'Demasiados intentos seguidos',
    'message' => 'Para proteger el sitio, pausamos tus solicitudes. Vuelve a intentarlo en '.(\App\Support\ErrorPage::waitText($exception ?? null) ?? 'un minuto').'.',
    'actions' => [
        ['label' => 'Intentar de nuevo', 'url' => \App\Support\ErrorPage::retryUrl()],
        ['label' => 'Ir al inicio', 'url' => url('/')],
    ],
])
