@extends('layouts.error', [
    'code' => '402',
    'title' => 'Esta página no está disponible',
    'message' => 'No podemos mostrar este contenido por ahora.',
    'actions' => [
        ['label' => 'Ir al inicio', 'url' => url('/')],
        ['label' => 'Ver catálogo de cursos', 'url' => url('/cursos')],
    ],
    'back' => true,
])
