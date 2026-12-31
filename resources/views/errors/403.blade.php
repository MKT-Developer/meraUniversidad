@extends('layouts.error', [
    'code' => '403',
    'art' => 'candado',
    'title' => 'No tienes acceso a esta página',
    'message' => 'Tu cuenta no tiene permiso para ver esta sección. Si la necesitas, pídele acceso a un administrador.',
    'actions' => [
        ['label' => 'Ir al inicio', 'url' => url('/')],
        ['label' => 'Ver catálogo de cursos', 'url' => url('/cursos')],
    ],
    'back' => true,
])
