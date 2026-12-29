<?php

namespace App\Http\Controllers;

use App\Concerns\AuthorizesTeamModule;
use App\Enums\Feature;
use App\Enums\TeamPermission;
use App\Http\Requests\PortfolioItem\SavePortfolioItemRequest;
use App\Http\Resources\PortfolioItemResource;
use App\Models\PortfolioItem;
use App\Support\CurrentTeam;
use App\Support\TenantStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class PortfolioItemController extends Controller
{
    use AuthorizesTeamModule;

    /**
     * Display a listing of the portfolio items.
     */
    public function index(Request $request): Response
    {
        $team = CurrentTeam::from($request);

        $this->authorizeModule($request->user(), $team, TeamPermission::ManagePortfolio);
        $this->authorizeFeature($team, Feature::CompanyProfile);

        $items = PortfolioItem::query()
            ->orderByDesc('completion_date')
            ->get();

        return Inertia::render('admin/portfolio/Index', [
            'items' => PortfolioItemResource::collection($items),
        ]);
    }

    /**
     * Store a newly created portfolio item.
     */
    public function store(SavePortfolioItemRequest $request): RedirectResponse
    {
        $team = $request->team();
        $this->authorizeFeature($team, Feature::CompanyProfile);

        $data = $request->validated();
        unset($data['image']);

        $image = $request->file('image');

        if ($image instanceof UploadedFile) {
            $this->authorizeFeature($team, Feature::FileUpload);
            $data['image_url'] = $this->storeImage($image, $team->id);
        }

        PortfolioItem::create([
            'team_id' => $team->id,
            ...$data,
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Portfolio ditambahkan.'),
        ]);

        return back();
    }

    /**
     * Update the specified portfolio item.
     */
    public function update(SavePortfolioItemRequest $request): RedirectResponse
    {
        $team = $request->team();
        $this->authorizeFeature($team, Feature::CompanyProfile);

        $item = PortfolioItem::query()
            ->findOrFail((int) $request->route('portfolioItem'));

        $data = $request->validated();
        unset($data['image']);

        $image = $request->file('image');

        if ($image instanceof UploadedFile) {
            $this->authorizeFeature($team, Feature::FileUpload);
            $this->deleteStoredImage($item->image_url, $team->id);
            $data['image_url'] = $this->storeImage($image, $team->id);
        }

        $item->update($data);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Portfolio diperbarui.'),
        ]);

        return back();
    }

    /**
     * Remove the specified portfolio item.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $team = CurrentTeam::from($request);

        $this->authorizeModule($request->user(), $team, TeamPermission::ManagePortfolio);
        $this->authorizeFeature($team, Feature::CompanyProfile);

        $item = PortfolioItem::query()
            ->findOrFail((int) $request->route('portfolioItem'));

        $this->deleteStoredImage($item->image_url, $team->id);
        $item->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Portfolio dihapus.'),
        ]);

        return back();
    }

    /**
     * Store an uploaded portfolio image under the tenant's private directory.
     */
    private function storeImage(UploadedFile $file, int $teamId): string
    {
        $filename = Str::uuid()->toString().'.'.$file->extension();

        app(TenantStorage::class)->put('portfolio', $filename, $file->getContent());

        return route('public.tenant-media', ['teamId' => $teamId, 'file' => $filename]);
    }

    /**
     * Delete a previously uploaded portfolio image, ignoring external URLs.
     */
    private function deleteStoredImage(?string $url, int $teamId): void
    {
        if ($url === null || $url === '') {
            return;
        }

        $path = (string) parse_url($url, PHP_URL_PATH);
        $prefix = "/media/tenants/{$teamId}/portfolio/";

        if (! str_starts_with($path, $prefix)) {
            return;
        }

        $filename = basename($path);

        if ($filename === '' || $filename === '.' || $filename === '..') {
            return;
        }

        app(TenantStorage::class)->delete('portfolio', $filename);
    }
}
