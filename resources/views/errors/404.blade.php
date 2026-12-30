@extends('layouts.error', [
    'code' => '404',
    'title' => 'No encontramos esta página',
    'message' => 'Puede que el link esté incompleto, que la página haya cambiado de dirección o que ya no esté publicada.',
    'note' => 'Si alguien te compartió este link, pídele que te lo envíe de nuevo.',
    'actions' => [
        ['label' => 'Ir al inicio', 'url' => url('/')],
        ['label' => 'Ver catálogo de cursos', 'url' => url('/cursos')],
    ],
    'back' => true,
])
