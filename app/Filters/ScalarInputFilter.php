<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Isian biasa harus berupa teks. Tanpa ini, kiriman seperti "email[]=x" membuat
 * trim() dan teman-temannya berhenti dengan galat 500.
 */
class ScalarInputFilter implements FilterInterface
{
    /**
     * Isian yang memang dikirim sebagai daftar oleh formulir.
     * Tambahkan di sini bila membuat formulir baru dengan name="...[]" (selain input berkas).
     */
    private const LIST_FIELDS = [
        'ecommerce_platform',
        'ecommerce_url',
        'produk_nama',
        'produk_harga',
        'produk_deskripsi',
        'video_links',
    ];

    public function before(RequestInterface $request, $arguments = null)
    {
        if (!$request instanceof IncomingRequest) {
            return;
        }

        foreach (['get', 'post'] as $source) {
            $values = service('superglobals')->getGlobalArray($source);
            $clean  = $this->clean($values);

            if ($clean !== $values) {
                $request->setGlobal($source, $clean);
            }
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }

    private function clean(array $values): array
    {
        foreach ($values as $name => $value) {
            if (in_array($name, self::LIST_FIELDS, true)) {
                // Daftar satu tingkat saja: isinya pun harus teks.
                $values[$name] = is_array($value)
                    ? array_map(static fn ($item) => is_array($item) ? '' : $item, $value)
                    : [];
            } elseif (is_array($value)) {
                $values[$name] = '';
            }
        }

        return $values;
    }
}
