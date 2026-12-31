@extends('layouts.error', [
    'code' => '503',
    'art' => 'engranes',
    'title' => 'Estamos en mantenimiento',
    'message' => 'Estamos actualizando el sitio. Vuelve a intentarlo en '.(\App\Support\ErrorPage::waitText($exception ?? null) ?? 'unos minutos').'.',
    'actions' => [
        ['label' => 'Intentar de nuevo', 'url' => \App\Support\ErrorPage::retryUrl()],
    ],
])
