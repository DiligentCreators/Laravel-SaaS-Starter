<?php

namespace App\Http\Controllers\Files;

use App\Audit\AuditLogger;
use App\Http\Controllers\Controller;
use App\Http\Requests\Files\StoreFileRequest;
use App\Models\StoredFile;
use App\Models\Team;
use App\Tenancy\TenantStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StoredFileController extends Controller
{
    public function __construct(
        private TenantStorage $tenantStorage,
        private AuditLogger $auditLogger,
    ) {}

    /**
     * Display files for the current team.
     */
    public function index(Request $request, Team $current_team): Response
    {
        abort_unless($request->user()?->hasWorkspacePermission($current_team, 'files.view'), 403);

        $files = StoredFile::query()
            ->latest()
            ->get()
            ->map(fn (StoredFile $file) => [
                'id' => $file->id,
                'name' => $file->name,
                'size' => $file->size,
                'createdAt' => $file->created_at?->toISOString(),
            ]);

        return Inertia::render('files/index', [
            'files' => $files,
        ]);
    }

    /**
     * Store a newly uploaded file.
     */
    public function store(StoreFileRequest $request, Team $current_team): RedirectResponse
    {
        $uploaded = $request->file('file');
        $path = $uploaded->store($this->tenantStorage->path('files'), 'local');

        $file = StoredFile::query()->create([
            'team_id' => $current_team->id,
            'user_id' => $request->user()->id,
            'disk' => 'local',
            'path' => $path,
            'name' => basename(str_replace('\\', '/', $uploaded->getClientOriginalName())),
            'mime_type' => $uploaded->getClientMimeType(),
            'size' => $uploaded->getSize(),
        ]);

        $this->auditLogger->record($request->user(), $current_team, 'file.uploaded', $file);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('File uploaded.')]);

        return to_route('files.index', $current_team);
    }

    /**
     * Download a team file.
     */
    public function download(Request $request, Team $current_team, StoredFile $file): StreamedResponse
    {
        abort_unless($request->user()?->hasWorkspacePermission($current_team, 'files.view'), 403);

        $this->ensureFileBelongsToTeam($current_team, $file);

        abort_unless(Storage::disk($file->disk)->exists($file->path), 404);

        return Storage::disk($file->disk)->download($file->path, $file->name);
    }

    /**
     * Delete a team file.
     */
    public function destroy(Request $request, Team $current_team, StoredFile $file): RedirectResponse
    {
        abort_unless($request->user()?->hasWorkspacePermission($current_team, 'files.delete'), 403);

        $this->ensureFileBelongsToTeam($current_team, $file);

        Storage::disk($file->disk)->delete($file->path);
        $file->delete();

        $this->auditLogger->record($request->user(), $current_team, 'file.deleted', $file);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('File deleted.')]);

        return to_route('files.index', $current_team);
    }

    /**
     * Abort when the file does not belong to the current team or tenant path.
     */
    private function ensureFileBelongsToTeam(Team $team, StoredFile $file): void
    {
        abort_unless($file->team_id === $team->id, 404);
        abort_unless(str_starts_with($file->path, 'tenants/'.$team->id.'/'), 404);
    }
}
