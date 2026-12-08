<?php

declare(strict_types=1);

namespace professionalweb\IntegrationHub\IntegrationHub\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Symfony\Component\HttpFoundation\Response;
use professionalweb\IntegrationHub\IntegrationHubCommon\Jobs\NewRequest;
use professionalweb\IntegrationHub\IntegrationHubCommon\Traits\UseRequestRepository;
use professionalweb\IntegrationHub\IntegrationHubDB\Models\Request as RequestModel;
use professionalweb\IntegrationHub\IntegrationHubDB\Models\Flow;
use professionalweb\IntegrationHub\IntegrationHubCommon\Interfaces\Repositories\RequestRepository;

/**
 * Controller to work with events/requests
 */
class EventController extends Controller
{
    use UseRequestRepository, DispatchesJobs;

    public function __construct(RequestRepository $repository)
    {
        $this->setRequestRepository($repository);
    }

    /**
     * Get event list
     */
    public function index(Request $request): Response
    {
        $query = $this->ownedRequests($request);
        $limit = max(1, min(100, $request->integer('limit', 50)));
        $offset = max($request->integer('offset'), 0);
        $total = $query->count();
        $items = $query->orderBy('id')->skip($offset)->take($limit)->get()
            ->map(fn (RequestModel $model) => $model->attributesToArray());

        return response()->json(['data' => $items, 'total' => $total, 'limit' => $limit, 'offset' => $offset]);
    }

    /**
     * Get model
     */
    public function view(Request $request, string $id): Response
    {
        return response()->json($this->ownedRequests($request)->findOrFail($id)->attributesToArray());
    }

    /**
     * Store event
     */
    public function store(Request $request): Response
    {
        $data = $request->all();
        $client = $request->attributes->get('application');
        if (!$client && $request->route('id')) {
            $previous = $this->ownedRequests($request)->findOrFail($request->route('id'));
            $client = DB::table('api_clients')->where('id', $previous->application_id)->first(['id', 'owner_id']);
        }
        abort_unless($client, 401);

        /** @var RequestModel $model */
        $model = $this->getRequestRepository()->create([
            'application_id' => $client->id,
            'body'           => [
                'original' => $data,
            ],
        ]);
        if ($request->attributes->get('ihub.requires-owned-flow') || config('deployment.enabled')) {
            $flow = Flow::query()->where('owner_id', $client->owner_id)
                ->where('is_default', true)->where('is_active', true)->first();
            abort_unless($flow, 422, 'The API client owner has no active default workflow.');
            $model->setCurrentStep($flow->id, '');
        }
        $this->getRequestRepository()->save($model);

        $this->sendEvent($model);

        return response()->json($model->attributesToArray());
    }

    /**
     * Send request
     */
    protected function sendEvent(RequestModel $model): void
    {
        $this->dispatch(
            (new NewRequest($model))
                ->onConnection(config('integration-hub.new-event-connection'))
                ->onQueue(config('integration-hub.new-event-queue'))
        );
    }

    /**
     * Delete event
     */
    public function destroy(Request $request, string $id): Response
    {
        $this->getRequestRepository()->remove($this->ownedRequests($request)->findOrFail($id));

        return response()->noContent();
    }

    /**
     * Get model by id
     */
    protected function ownedRequests(Request $request): Builder
    {
        $owner = $request->user()?->uuid ?? $request->user()?->getAuthIdentifier();
        abort_unless($owner, 401);

        return RequestModel::query()->whereIn('application_id',
            DB::table('api_clients')->select('id')->where('owner_id', $owner));
    }
}
