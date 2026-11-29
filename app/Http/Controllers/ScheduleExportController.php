<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ScheduleExportController extends Controller
{
    // Coordinator: ตารางสอบทั้งหมด
    public function all(): StreamedResponse
    {
        return $this->download(null);
    }

    // Coordinator: ตารางสอบของอาจารย์ที่เลือก
    public function byLecturer(Request $request): StreamedResponse
    {
        $data = $request->validate([
            'user_code' => 'required|string|exists:user,user_code',
        ]);

        return $this->download($data['user_code']);
    }

    // Lecturer: ตารางสอบของตัวเอง
    public function mine(Request $request): StreamedResponse
    {
        // ตรวจสอบชื่อ Session ที่ระบบ Login ใช้จริงก่อนเปิด Route นี้
        $userCode = $request->session()->get('user_code');

        abort_unless($userCode, 403, 'ไม่พบข้อมูลอาจารย์ที่เข้าสู่ระบบ');

        return $this->download($userCode);
    }

    private function download(?string $userCode): StreamedResponse
    {
        $query = Project::query()
            ->whereNotNull('exam_datetime')
            ->where('status_project', '!=', 'withdrawn')
            ->orderBy('exam_datetime')
            ->orderBy('project_code');

        if ($userCode !== null) {
            $query->whereHas('projectLecturers', function ($q) use ($userCode) {
                $q->where('user_code', $userCode)
                  ->whereIn('relationship_id', [1, 2]);
            });
        }

        $projects = $query->get();

        $filename = $userCode === null
            ? 'exam_schedule_all.csv'
            : 'exam_schedule_' .
                preg_replace('/[^A-Za-z0-9_-]/', '_', $userCode) .
                '.csv';

        return response()->streamDownload(function () use ($projects, $userCode) {
            $file = fopen('php://output', 'w');

            // Excel อ่านภาษาไทยได้
            fwrite($file, "\xEF\xBB\xBF");

            fputcsv($file, [
                'วันสอบ',
                'เวลาเริ่ม',
                'เวลาสิ้นสุด',
                'รหัสโครงงาน',
                'ชื่อโครงงาน',
                'รหัสอาจารย์',
                'ชื่ออาจารย์',
                'บทบาท',
                'สถานที่สอบ',
                'project_id',
            ]);

            $userNames = DB::table('user')
                ->select('user_code', 'firstname_user', 'lastname_user')
                ->get()
                ->keyBy('user_code');

            foreach ($projects as $project) {
                $lecturers = $project->projectLecturers()
                    ->whereIn('relationship_id', [1, 2])
                    ->orderBy('relationship_id')
                    ->orderBy('sort_order')
                    ->get();

                foreach ($lecturers as $lecturer) {
                    if ($userCode !== null &&
                        strcasecmp($lecturer->user_code, $userCode) !== 0) {
                        continue;
                    }

                    $person = $userNames->get($lecturer->user_code);

                    $name = $person
                        ? trim($person->firstname_user . ' ' .
                               $person->lastname_user)
                        : '';

                    $role = $lecturer->relationship_id == 1
                        ? 'อาจารย์ที่ปรึกษา'
                        : 'กรรมการสอบ ' . $lecturer->sort_order;

                    fputcsv($file, [
                        $project->exam_datetime?->format('d/m/Y'),
                        $project->exam_datetime?->format('H:i'),
                        $project->exam_end_time?->format('H:i'),
                        $project->display_project_code,
                        $project->project_name,
                        $lecturer->user_code,
                        $name,
                        $role,
                        $project->exam_location ?? '',
                        $project->project_id,
                    ]);
                }
            }

            fclose($file);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
