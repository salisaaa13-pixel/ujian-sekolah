<?php

namespace App\Http\Controllers;

use App\Models\Group;
use App\Models\Tenant;
use App\Models\User;
use App\Services\CsvService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class GroupController extends Controller
{
    public function __construct(private CsvService $csv) {}

    public function index(Request $request)
    {
        $tenant = $this->adminTenant($request);
        $groups = Group::where('tenant_id', $tenant->id)
            ->withCount('members')
            ->orderByRaw('archived_at IS NOT NULL')
            ->orderBy('name')
            ->paginate(20);

        return view('tenant.groups.index', compact('tenant', 'groups'));
    }

    public function store(Request $request)
    {
        $tenant = $this->adminTenant($request);
        $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);

        $data = $request->validate([
            'code' => [
                'required', 'string', 'max:50', 'regex:/^[A-Z0-9._-]+$/',
                Rule::unique('groups', 'code')->where('tenant_id', $tenant->id),
            ],
            'name' => ['required', 'string', 'max:100'],
        ]);

        Group::create([
            'id' => (string) Str::ulid(),
            'tenant_id' => $tenant->id,
            'code' => $data['code'],
            'name' => $data['name'],
        ]);

        return back()->with('success', 'Kelompok berhasil dibuat.');
    }

    public function show(Request $request, string $slug, string $groupId)
    {
        $tenant = $this->adminTenant($request);
        $group = Group::where('tenant_id', $tenant->id)->where('id', $groupId)->firstOrFail();

        $members = User::join('group_members', function ($j) {
            $j->on('group_members.student_id', '=', 'users.id')
                ->on('group_members.tenant_id', '=', 'users.tenant_id');
        })
            ->where('group_members.tenant_id', $tenant->id)
            ->where('group_members.group_id', $group->id)
            ->orderBy('users.name')
            ->select('users.*')
            ->get();

        $memberIds = $members->pluck('id')->all();
        $availableStudents = User::where('tenant_id', $tenant->id)
            ->where('role', 'student')
            ->where('is_active', true)
            ->when(! empty($memberIds), fn ($q) => $q->whereNotIn('id', $memberIds))
            ->orderBy('name')
            ->get();

        return view('tenant.groups.show', compact('tenant', 'group', 'members', 'availableStudents'));
    }

    public function addMember(Request $request, string $slug, string $groupId)
    {
        $tenant = $this->adminTenant($request);
        $group = Group::where('tenant_id', $tenant->id)->where('id', $groupId)->firstOrFail();

        $data = $request->validate(['student_id' => ['required', 'string']]);
        $student = User::where('tenant_id', $tenant->id)
            ->where('id', $data['student_id'])
            ->where('role', 'student')
            ->firstOrFail();

        DB::table('group_members')->insertOrIgnore([
            'tenant_id' => $tenant->id,
            'group_id' => $group->id,
            'student_id' => $student->id,
            'created_at' => now('UTC')->format('Y-m-d H:i:s.u'),
        ]);

        return back()->with('success', 'Peserta ditambahkan ke kelompok.');
    }

    public function removeMember(Request $request, string $slug, string $groupId, string $studentId)
    {
        $tenant = $this->adminTenant($request);
        $group = Group::where('tenant_id', $tenant->id)->where('id', $groupId)->firstOrFail();

        DB::table('group_members')
            ->where('tenant_id', $tenant->id)
            ->where('group_id', $group->id)
            ->where('student_id', $studentId)
            ->delete();

        return back()->with('success', 'Peserta dikeluarkan dari kelompok.');
    }

    public function toggleArchive(Request $request, string $slug, string $groupId)
    {
        $tenant = $this->adminTenant($request);
        $group = Group::where('tenant_id', $tenant->id)->where('id', $groupId)->firstOrFail();

        $group->archived_at = $group->isArchived() ? null : now('UTC');
        $group->save();

        return back()->with('success', $group->isArchived() ? 'Kelompok diarsipkan.' : 'Kelompok diaktifkan kembali.');
    }

    public function showImport(Request $request)
    {
        $tenant = $this->adminTenant($request);

        return view('tenant.groups.import', compact('tenant'));
    }

    public function previewImport(Request $request)
    {
        $tenant = $this->adminTenant($request);
        $request->validate([
            'csv_file' => ['required', 'file', 'max:2048'],
        ]);

        $raw = (string) file_get_contents($request->file('csv_file')->getRealPath());
        $result = $this->csv->validateStudentImport($tenant, $raw);

        if (empty($result['errors'])) {
            $request->session()->put("csv_import_{$tenant->id}", $raw);
        } else {
            $request->session()->forget("csv_import_{$tenant->id}");
        }

        return view('tenant.groups.import', [
            'tenant' => $tenant,
            'previewRows' => $result['rows'],
            'previewErrors' => $result['errors'],
        ]);
    }

    public function commitImport(Request $request)
    {
        $tenant = $this->adminTenant($request);
        $actor = Auth::guard('web')->user();

        $raw = (string) $request->session()->pull("csv_import_{$tenant->id}", '');
        if ($raw === '') {
            return redirect()->route('tenant.import.show', ['slug' => $tenant->slug])
                ->withErrors(['csv_file' => 'Tidak ada preview impor yang valid. Unggah ulang file CSV.']);
        }

        $credentials = $this->csv->commitStudentImport($tenant, $actor, $raw);

        return view('tenant.groups.import-result', compact('tenant', 'credentials'));
    }

    private function adminTenant(Request $request): Tenant
    {
        $user = Auth::guard('web')->user();
        abort_unless($user && $user->isAdmin(), 403);

        return $request->attributes->get('tenant');
    }
}
