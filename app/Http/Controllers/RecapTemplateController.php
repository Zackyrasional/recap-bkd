<?php

namespace App\Http\Controllers;

use App\Models\RecapBatch;
use App\Models\RecapTemplate;
use Illuminate\Http\Request;

class RecapTemplateController extends Controller
{
    public function index()
    {
        $templates = RecapTemplate::orderBy('nama_template')->get();

        return view('recap.templates', compact('templates'));
    }

    /** Dipanggil lewat fetch() dari halaman preview (JSON) atau form biasa. */
    public function store(Request $request)
    {
        $data = $request->validate([
            'nama_template' => 'required|string|max:100|unique:recap_templates,nama_template',
            'judul_default' => 'nullable|string|max:255',
            'columns_json'  => 'required|string',
        ], [
            'nama_template.required' => 'Nama template wajib diisi.',
            'nama_template.unique'   => 'Nama template sudah dipakai, gunakan nama lain.',
        ]);

        $columns = RecapBatch::cleanColumns($data['columns_json']);

        if (! $columns) {
            return response()->json([
                'message' => 'Susunan kolom tidak valid.',
                'errors'  => ['columns_json' => ['Minimal harus ada 1 kolom.']],
            ], 422);
        }

        $template = RecapTemplate::create([
            'nama_template' => $data['nama_template'],
            'judul_default' => $data['judul_default'] ?? null,
            'columns'       => $columns,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => "Template \"{$template->nama_template}\" berhasil disimpan.",
                'id'      => $template->id,
            ]);
        }

        return redirect()->route('recaps.templates.index')
            ->with('success', "Template \"{$template->nama_template}\" berhasil disimpan.");
    }

    public function destroy(RecapTemplate $template)
    {
        $name = $template->nama_template;
        $template->delete();

        return redirect()->route('recaps.templates.index')
            ->with('success', "Template \"{$name}\" dihapus.");
    }
}