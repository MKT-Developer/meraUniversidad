@extends('layouts.error', [
    'code' => '419',
    'art' => 'reloj',
    'title' => 'La página caducó',
    'message' => 'Pasó mucho tiempo sin actividad y, por seguridad, no se envió lo que escribiste. Abre de nuevo la página y vuelve a intentarlo.',
    'actions' => [
        ['label' => 'Abrir de nuevo', 'url' => \App\Support\ErrorPage::retryUrl()],
        ['label' => 'Ir al inicio', 'url' => url('/')],
    ],
])
