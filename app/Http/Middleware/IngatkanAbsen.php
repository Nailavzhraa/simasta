<?php

namespace App\Http\Middleware;

use App\Support\PengingatAbsen;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/** Mengirim notifikasi lonceng pengingat absen (sekali sehari) saat mahasiswa membuka SIMASTA. */
class IngatkanAbsen
{
    public function __construct(private PengingatAbsen $pengingat)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('GET') && $request->user()) {
            try {
                $this->pengingat->cek($request->user());
            } catch (Throwable $e) {
                report($e);
            }
        }

        return $next($request);
    }
}
