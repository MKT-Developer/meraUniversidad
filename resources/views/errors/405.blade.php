@extends('layouts.error', [
    'code' => '405',
    'title' => 'Esta dirección no se puede abrir así',
    'message' => 'Es una acción interna del sitio, no una página. Entra desde el inicio para llegar a lo que buscas.',
    'actions' => [
        ['label' => 'Ir al inicio', 'url' => url('/')],
        ['label' => 'Ver catálogo de cursos', 'url' => url('/cursos')],
    ],
    'back' => true,
])
