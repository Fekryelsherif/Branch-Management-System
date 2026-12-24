<?php

namespace App\Http\Controllers\Api\Employee;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Client;
use App\Models\Service;
use App\Models\City;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class ClientController extends Controller
{
    /**
     * GET all clients - للعملاء الخاصين بالموظف فقط
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $clients = Client::with(['services', 'city'])
            ->where('created_by', $user->id)
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'count' => $clients->count(),
            'clients' => $clients
        ]);
    }

    /**
     * POST create client - العميل يضاف للموظف اللي عامله
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:clients,email',
            'phone' => 'required|string|max:20',
            'national_id' => 'nullable|string|max:50',
            'address' => 'required|string',
            'location' => 'nullable|string',
            'notes' => 'nullable|string',
            'city_id' => 'required|exists:cities,id',
            'services' => 'sometimes|array',
            'services.*' => 'exists:services,id',
        ]);

        // إضافة الموظف اللي عامل العميل
        $data['created_by'] = $user->id;

        $client = Client::create($data);

        if (isset($data['services'])) {
            $client->services()->sync($data['services']);
        }

        return response()->json([
            'message' => '✅ تم إنشاء العميل بنجاح',
            'client' => $client->load('services', 'city')
        ], 201);
    }

    /**
     * GET single client - فقط إذا كان العميل تابع للموظف
     */
    public function show(Request $request, $id): JsonResponse
    {
        $user = $request->user();

        $client = Client::with(['services', 'city'])
            ->where('created_by', $user->id)
            ->findOrFail($id);

        return response()->json([
            'client' => $client
        ]);
    }

    /**
     * PUT update client - فقط إذا كان العميل تابع للموظف
     */
    public function update(Request $request, $id): JsonResponse
    {
        $user = $request->user();

        // التأكد من أن العميل تابع للموظف
        $client = Client::where('created_by', $user->id)
            ->findOrFail($id);

        $data = $request->validate([
            'name' => 'sometimes|string|max:255',
            'email' => 'sometimes|email|unique:clients,email,' . $id,
            'phone' => 'sometimes|string|max:20',
            'national_id' => 'nullable|string|max:50',
            'address' => 'sometimes|string',
            'location' => 'nullable|string',
            'notes' => 'nullable|string',
            'city_id' => 'sometimes|exists:cities,id',
            'services' => 'sometimes|array',
            'services.*' => 'exists:services,id',
        ]);

        $client->update($data);

        if (isset($data['services'])) {
            $client->services()->sync($data['services']);
        }

        return response()->json([
            'message' => '✅ تم تحديث بيانات العميل بنجاح',
            'client' => $client->load('services', 'city')
        ]);
    }

    /**
     * DELETE client - فقط إذا كان العميل تابع للموظف
     */
    public function destroy(Request $request, $id): JsonResponse
    {
        $user = $request->user();

        // التأكد من أن العميل تابع للموظف
        $client = Client::where('created_by', $user->id)
            ->findOrFail($id);

        $client->services()->detach();
        $client->delete();

        return response()->json([
            'message' => '✅ تم حذف العميل بنجاح'
        ]);
    }

    // _____________________________________***_____________________________________

    /**
     * Functions of Clients & Services
     * 1. إضافة ربط بين عملاء وخدمات - للعملاء الخاصين بالموظف فقط
     */
    public function storeClientService(Request $request): JsonResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'client_ids' => 'required|array',
            'client_ids.*' => 'exists:clients,id',
            'service_ids' => 'required|array',
            'service_ids.*' => 'exists:services,id',
        ]);

        // التحقق من أن العملاء مملوكين للموظف الحالي
        $userClients = Client::where('created_by', $user->id)
            ->whereIn('id', $data['client_ids'])
            ->pluck('id')
            ->toArray();

        if (count($userClients) !== count($data['client_ids'])) {
            return response()->json([
                'message' => '❌ بعض العملاء المحددين غير موجودين أو لا تملك صلاحية الوصول إليهم'
            ], 403);
        }

        foreach ($userClients as $clientId) {
            $client = Client::find($clientId);
            $client->services()->syncWithoutDetaching($data['service_ids']);
        }

        return response()->json([
            'message' => '✅ تم ربط العملاء بالخدمات بنجاح'
        ]);
    }

    /**
     * 2. عرض كل العملاء مع الخدمات المرتبطة بيهم - للعملاء الخاصين بالموظف فقط
     */
    public function indexOfClientService(Request $request): JsonResponse
    {
        $user = $request->user();

        $clients = Client::with('services:id,name')
            ->where('created_by', $user->id)
            ->get(['id', 'name']);

        return response()->json([
            'count' => $clients->count(),
            'clients' => $clients
        ]);
    }

    /**
     * عرض كل العملاء مع الخدمات المرتبطة بيهم - للعملاء الخاصين بالموظف فقط
     */
    public function indexClients(Request $request): JsonResponse
    {
        $user = $request->user();

        $clients = Client::with('services:id,name')
            ->where('created_by', $user->id)
            ->get(['id', 'name', 'email', 'phone']);

        return response()->json([
            'count' => $clients->count(),
            'clients' => $clients
        ]);
    }

    /**
     * عرض كل الخدمات مع العملاء المرتبطين بيها - للعملاء الخاصين بالموظف فقط
     */
    public function indexServices(Request $request): JsonResponse
    {
        $user = $request->user();

        $services = Service::with(['clients' => function ($query) use ($user) {
            $query->where('created_by', $user->id)->select('clients.id', 'name');
        }])->get(['id', 'name']);

        return response()->json([
            'count' => $services->count(),
            'services' => $services
        ]);
    }

    /**
     * تعديل الخدمات المرتبطة بعميل معيّن - فقط إذا كان العميل مملوك للموظف
     */
    public function updateClientServices(Request $request, $clientId): JsonResponse
    {
        $user = $request->user();

        $client = Client::where('created_by', $user->id)
            ->findOrFail($clientId);

        $data = $request->validate([
            'service_ids' => 'required|array',
            'service_ids.*' => 'exists:services,id',
        ]);

        $client->services()->sync($data['service_ids']);

        return response()->json([
            'message' => '✅ تم تحديث الخدمات الخاصة بالعميل بنجاح',
            'client' => $client->load('services:id,name'),
        ]);
    }

    /**
     * تعديل العملاء المرتبطين بخدمة معيّنة - للعملاء الخاصين بالموظف فقط
     */
    public function updateServiceClients(Request $request, $serviceId): JsonResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'client_ids' => 'required|array',
            'client_ids.*' => 'exists:clients,id',
        ]);

        // التحقق من أن العملاء مملوكين للموظف الحالي
        $userClients = Client::where('created_by', $user->id)
            ->whereIn('id', $data['client_ids'])
            ->pluck('id')
            ->toArray();

        if (count($userClients) !== count($data['client_ids'])) {
            return response()->json([
                'message' => '❌ بعض العملاء المحددين غير موجودين أو لا تملك صلاحية الوصول إليهم'
            ], 403);
        }

        $service = Service::findOrFail($serviceId);

        // Sync only this employee's clients; never detach other employees' clients.
        $otherClientIds = $service->clients()
            ->where('clients.created_by', '!=', $user->id)
            ->pluck('clients.id')
            ->all();
        $service->clients()->sync(array_merge($otherClientIds, $userClients));

        return response()->json([
            'message' => '✅ تم تحديث العملاء المرتبطين بالخدمة بنجاح',
            'service' => $service->load(['clients' => function ($query) use ($user) {
                $query->where('created_by', $user->id)->select('clients.id', 'name');
            }]),
        ]);
    }

    /**
     * حذف العلاقة بين عميل وخدمة - فقط إذا كان العميل مملوك للموظف
     */
    public function detachServiceFromClient(Request $request, $clientId, $serviceId): JsonResponse
    {
        $user = $request->user();

        $client = Client::where('created_by', $user->id)
            ->findOrFail($clientId);

        $client->services()->detach($serviceId);

        return response()->json([
            'message' => '✅ تم إزالة الخدمة من العميل بنجاح',
        ]);
    }

    // _____________________________________***_____________________________________

    /**
     * Profile functions
     */
    public function profile(Request $request): JsonResponse
    {
        $user = $request->user()->makeHidden(['email_verified_at']);
        return response()->json(['user' => $user]);
    }

    /**
     * تحديث بيانات المستخدم الحالي
     */
    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'fname' => 'sometimes|string|max:50',
            'lname' => 'sometimes|string|max:50',
            'email' => 'sometimes|email|unique:users,email,' . $user->id,
            'password' => 'sometimes|min:8|confirmed',
            'current_password' => 'required_with:password|string',
        ]);

        if (isset($data['password'])) {
            if (!\Illuminate\Support\Facades\Hash::check($data['current_password'] ?? '', $user->password)) {
                throw \Illuminate\Validation\ValidationException::withMessages(['current_password' => ['Current password is incorrect.']]);
            }
            $data['password'] = bcrypt($data['password']);
        }
        unset($data['current_password']);

        $user->update($data);

        return response()->json([
            'message' => '✅ تم تحديث الملف الشخصي بنجاح',
            'user' => $user->makeHidden(['email_verified_at']),
        ]);
    }

    /**
     * حذف حساب المستخدم الحالي
     */
    public function deleteProfile(Request $request): JsonResponse
    {
        $user = $request->user();

        // حذف جميع العملاء التابعين لهذا الموظف أولاً
        Client::where('created_by', $user->id)->delete();

        $user->tokens()->delete();
        $user->delete();

        return response()->json([
            'message' => '✅ تم حذف الحساب وجميع البيانات المرتبطة به بنجاح'
        ]);
    }

    /**
     * إحصائيات العملاء للموظف الحالي
     */
    public function clientStats(Request $request): JsonResponse
    {
        $user = $request->user();

        $totalClients = Client::where('created_by', $user->id)->count();
        $clientsWithServices = Client::where('created_by', $user->id)
            ->whereHas('services')
            ->count();
        $recentClients = Client::where('created_by', $user->id)
            ->where('created_at', '>=', now()->subDays(30))
            ->count();

        return response()->json([
            'total_clients' => $totalClients,
            'clients_with_services' => $clientsWithServices,
            'recent_clients' => $recentClients,
        ]);
    }
}
