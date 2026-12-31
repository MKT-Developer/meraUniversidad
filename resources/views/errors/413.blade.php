@extends('layouts.error', [
    'code' => '413',
    'art' => 'archivo',
    'title' => 'El archivo es demasiado grande',
    'message' => 'Lo que intentaste subir supera el tamaño que acepta el sitio, así que no se guardó nada. Reduce el archivo y súbelo otra vez.',
    'actions' => [
        ['label' => 'Volver al formulario', 'url' => \App\Support\ErrorPage::retryUrl()],
        ['label' => 'Ir al inicio', 'url' => url('/')],
    ],
])
