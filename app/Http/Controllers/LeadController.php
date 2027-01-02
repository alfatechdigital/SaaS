<?php

namespace App\Http\Controllers;

use App\Concerns\AuthorizesTeamModule;
use App\Enums\Feature;
use App\Enums\LeadStatus;
use App\Enums\ProjectStatus;
use App\Enums\TeamPermission;
use App\Http\Requests\Lead\SaveLeadRequest;
use App\Http\Resources\LeadResource;
use App\Models\Lead;
use App\Models\Project;
use App\Support\CurrentTeam;
use App\Support\IndustryPreset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LeadController extends Controller
{
    use AuthorizesTeamModule;

    /**
     * Display the lead pipeline.
     */
    public function index(Request $request): Response
    {
        $team = CurrentTeam::from($request);

        $this->authorizeModule($request->user(), $team, TeamPermission::ManageLeads);
        $this->authorizeFeature($team, Feature::LeadManagement);

        $leads = Lead::query()
            ->orderByDesc('created_at')
            ->get();

        return Inertia::render('admin/leads/Index', [
            'leads' => LeadResource::collection($leads),
        ]);
    }

    /**
     * Store a newly created lead.
     */
    public function store(SaveLeadRequest $request): RedirectResponse
    {
        $team = $request->team();

        $this->authorizeFeature($team, Feature::LeadManagement);

        Lead::create([
            'team_id' => $team->id,
            ...$request->validated(),
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Lead added.'),
        ]);

        return back();
    }

    /**
     * Update the specified lead.
     */
    public function update(SaveLeadRequest $request): RedirectResponse
    {
        $this->authorizeFeature($request->team(), Feature::LeadManagement);

        $model = Lead::query()
            ->findOrFail((int) $request->route('lead'));

        $model->update($request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Lead updated.'),
        ]);

        return back();
    }

    /**
     * Remove the specified lead.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $team = CurrentTeam::from($request);

        $this->authorizeModule($request->user(), $team, TeamPermission::ManageLeads);
        $this->authorizeFeature($team, Feature::LeadManagement);

        Lead::query()
            ->findOrFail((int) $request->route('lead'))
            ->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Lead deleted.'),
        ]);

        return back();
    }

    /**
     * Convert a won lead into a project.
     *
     * Ported from `convertLeadToProject()` in the template's `firestoreService`.
     * Differences: the project's PIC is the acting user rather than a hardcoded
     * engineer, and activity logging is handled by `ActivityObserver`.
     *
     * `projects.lead_id` (unique) records the source lead, so a repeated
     * conversion is refused instead of silently creating a second project.
     */
    public function convert(Request $request): RedirectResponse
    {
        $team = CurrentTeam::from($request);

        $this->authorizeModule($request->user(), $team, TeamPermission::ManageLeads);
        $this->authorizeFeature($team, Feature::LeadManagement);

        $lead = Lead::query()
            ->findOrFail((int) $request->route('lead'));

        abort_unless($lead->status === LeadStatus::Won, 422, __('Only leads with status Won can be converted.'));

        $alreadyConverted = Project::query()
            ->where('lead_id', $lead->id)
            ->exists();

        if ($alreadyConverted) {
            Inertia::flash('toast', [
                'type' => 'warning',
                'message' => __('This lead has already been converted.'),
            ]);

            return back();
        }

        $deadline = now()->addDays(45);

        Project::create([
            'team_id' => $team->id,
            'lead_id' => $lead->id,
            'name' => $lead->potential_project ?: __(':project :company', [
                'project' => IndustryPreset::label($team, 'project', 'Projects'),
                'company' => $lead->company_name,
            ]),
            'client_name' => $lead->company_name,
            'description' => __('Converted from the sales pipeline (:contact - :phone). Notes: :notes', [
                'contact' => $lead->contact_name ?? '-',
                'phone' => $lead->phone ?? '-',
                'notes' => $lead->notes ?: __('No notes'),
            ]),
            'status' => ProjectStatus::Deal,
            'progress' => 5,
            'start_date' => now()->toDateString(),
            'deadline' => $deadline->toDateString(),
            'project_value' => $lead->estimated_value,
            'pic_id' => $request->user()?->id,
            'technologies' => [],
            'notes' => __('Converted from the pipeline on :date', [
                'date' => now()->translatedFormat('d F Y'),
            ]),
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Deal won! A new project has been created.'),
        ]);

        return to_route('projects.index', ['current_team' => $team->slug]);
    }
}
