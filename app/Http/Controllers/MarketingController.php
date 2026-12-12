<?php

namespace App\Http\Controllers;

use App\Models\MarketingCampaign;
use App\Models\MarketingRecipient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Maatwebsite\Excel\Facades\Excel;

class MarketingController extends Controller
{
    private const DIR = 'uploads/marketing';

    private function authorizeCompany(): void
    {
        $user = \Auth::guard('web')->user();
        abort_unless($user && $user->type === 'company', 403, __('Permission denied.'));
    }

    private function checkType(string $type): void
    {
        abort_unless(isset(MarketingCampaign::$types[$type]), 404);
    }

    public function index($type)
    {
        $this->authorizeCompany();
        $this->checkType($type);

        $campaigns = MarketingCampaign::where('created_by', \Auth::user()->creatorId())
            ->where('type', $type)->orderByDesc('id')->get();
        $title = MarketingCampaign::$types[$type];

        return view('marketing.index', compact('type', 'title', 'campaigns'));
    }

    public function store(Request $request, $type)
    {
        $this->authorizeCompany();
        $this->checkType($type);

        $rules = [
            'name'          => 'required|string|max:150',
            'contacts_file' => 'required|file|mimes:csv,txt,xlsx,xls|max:5120',
        ];
        if ($type === 'call') {
            $rules['voice_file'] = 'required|file|mimes:mp3,wav,ogg,m4a,aac,mpga|max:10240';
            $rules['message']    = 'nullable|string|max:1000';
        } elseif ($type === 'email') {
            $rules['subject'] = 'required|string|max:200';
            $rules['message'] = 'required|string|max:20000';
        } else {
            $rules['message'] = 'required|string|max:1000';
        }
        $request->validate($rules);

        [$valid, $invalid] = $this->parseContacts($request->file('contacts_file'), $type);
        if (count($valid) === 0) {
            return redirect()->back()->withInput()->with('error', __('No valid :what found in the uploaded file.', [
                'what' => $type === 'email' ? __('email addresses') : __('phone numbers'),
            ]));
        }

        $dir = storage_path(self::DIR);
        File::ensureDirectoryExists($dir);

        $contactsName = time() . '_contacts_' . \Str::random(6) . '.' . $request->file('contacts_file')->getClientOriginalExtension();
        $request->file('contacts_file')->move($dir, $contactsName);

        $voiceName = null;
        if ($type === 'call' && $request->hasFile('voice_file')) {
            $voiceName = time() . '_voice_' . \Str::random(6) . '.' . $request->file('voice_file')->getClientOriginalExtension();
            $request->file('voice_file')->move($dir, $voiceName);
        }

        $campaign = MarketingCampaign::create([
            'type'             => $type,
            'name'             => $request->name,
            'subject'          => $request->subject,
            'message'          => $request->message,
            'voice_file'       => $voiceName,
            'contacts_file'    => $contactsName,
            'total_recipients' => count($valid),
            'invalid_count'    => $invalid,
            'status'           => 'queued',
            'created_by'       => \Auth::user()->creatorId(),
        ]);

        $now = now();
        foreach (array_chunk($valid, 500) as $chunk) {
            MarketingRecipient::insert(array_map(fn ($c) => [
                'campaign_id' => $campaign->id, 'contact' => $c, 'status' => 'pending',
                'created_at' => $now, 'updated_at' => $now,
            ], $chunk));
        }

        return redirect()->route('marketing.index', $type)->with('success', __(':n recipients saved (:i skipped as invalid).', [
            'n' => count($valid), 'i' => $invalid,
        ]));
    }

    public function show($id)
    {
        $this->authorizeCompany();
        $campaign = MarketingCampaign::where('created_by', \Auth::user()->creatorId())->findOrFail($id);
        $recipients = $campaign->recipients()->orderBy('id')->paginate(100);
        $title = MarketingCampaign::$types[$campaign->type];

        return view('marketing.show', compact('campaign', 'recipients', 'title'));
    }

    public function file($id, $which)
    {
        $this->authorizeCompany();
        $campaign = MarketingCampaign::where('created_by', \Auth::user()->creatorId())->findOrFail($id);
        $name = $which === 'voice' ? $campaign->voice_file : ($which === 'contacts' ? $campaign->contacts_file : null);
        abort_unless($name, 404);
        $path = storage_path(self::DIR . '/' . basename($name));
        abort_unless(is_file($path), 404);

        return response()->file($path);
    }

    public function destroy($id)
    {
        $this->authorizeCompany();
        $campaign = MarketingCampaign::where('created_by', \Auth::user()->creatorId())->findOrFail($id);
        foreach ([$campaign->contacts_file, $campaign->voice_file] as $f) {
            if ($f && is_file($p = storage_path(self::DIR . '/' . basename($f)))) {
                File::delete($p);
            }
        }
        $type = $campaign->type;
        $campaign->delete();

        return redirect()->route('marketing.index', $type)->with('success', __('Campaign deleted.'));
    }

    /** @return array{0: string[], 1: int} valid unique contacts, invalid count */
    private function parseContacts($file, string $type): array
    {
        $ext = strtolower($file->getClientOriginalExtension());
        $cells = [];
        if (in_array($ext, ['xlsx', 'xls'])) {
            foreach (Excel::toArray(null, $file) as $sheet) {
                foreach ($sheet as $row) {
                    foreach ($row as $cell) {
                        $cells[] = (string) $cell;
                    }
                }
            }
        } else {
            $text = file_get_contents($file->getRealPath());
            $cells = preg_split('/[\r\n,;\t]+/', $text);
        }

        $valid = [];
        $invalid = 0;
        foreach ($cells as $cell) {
            $cell = trim($cell, " \t\n\r\0\x0B\"'");
            if ($cell === '') {
                continue;
            }
            if ($type === 'email') {
                $v = strtolower($cell);
                if (filter_var($v, FILTER_VALIDATE_EMAIL)) {
                    $valid[$v] = true;
                } elseif (strpos($cell, '@') !== false) {
                    $invalid++;
                }
            } else {
                $v = preg_replace('/[^\d+]/', '', $cell);
                $digits = preg_replace('/\D/', '', $v);
                if (strlen($digits) >= 7 && strlen($digits) <= 15) {
                    $valid[$v] = true;
                } elseif (strlen($digits) > 0 && !preg_match('/[a-z]/i', $cell)) {
                    $invalid++;
                }
            }
        }

        return [array_keys($valid), $invalid];
    }
}
