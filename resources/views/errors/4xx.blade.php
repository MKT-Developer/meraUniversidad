@extends('layouts.error', [
    'code' => $exception->getStatusCode(),
    'title' => 'No pudimos abrir esta página',
    'message' => 'La solicitud no se pudo procesar. Revisa la dirección o entra desde el inicio.',
    'actions' => [
        ['label' => 'Ir al inicio', 'url' => url('/')],
        ['label' => 'Ver catálogo de cursos', 'url' => url('/cursos')],
    ],
    'back' => true,
])
