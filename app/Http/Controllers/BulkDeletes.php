<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

trait BulkDeletes
{
    protected function runBulkDelete(Request $request, string $redirectRoute)
    {
        $validated = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer',
        ]);

        $ids = array_values(array_unique($validated['ids']));
        $deleted = [];
        $failed = [];

        foreach ($ids as $id) {
            $result = $this->performBulkDelete((int) $id);
            if (!empty($result['ok'])) {
                $deleted[] = $result['name'] ?? ('#' . $id);
            } else {
                $failed[] = ($result['name'] ?? ('#' . $id)) . ': ' . ($result['reason'] ?? 'Could not delete.');
            }
        }

        $redirect = redirect()->route($redirectRoute);

        if (count($deleted) > 0) {
            $redirect->with('success', count($deleted) . ' record(s) deleted: ' . implode(', ', $deleted) . '.');
        }

        if (count($failed) > 0) {
            $redirect->with('error', count($failed) . ' record(s) could not be deleted. ' . implode(' | ', $failed));
        }

        if (count($deleted) === 0 && count($failed) === 0) {
            $redirect->with('error', 'No records were selected.');
        }

        return $redirect;
    }
}
