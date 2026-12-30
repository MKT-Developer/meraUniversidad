@extends('layouts.error', [
    'code' => '401',
    'art' => 'candado',
    'title' => 'Necesitas iniciar sesión',
    'message' => 'Esta página es solo para personas con cuenta. Inicia sesión y vuelve a abrirla.',
    'actions' => [
        ['label' => 'Iniciar sesión', 'url' => url('/')],
        ['label' => 'Ver catálogo de cursos', 'url' => url('/cursos')],
    ],
])
