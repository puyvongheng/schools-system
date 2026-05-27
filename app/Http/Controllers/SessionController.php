<?php
namespace App\Http\Controllers;
use App\Models\Session;
use Illuminate\Http\Request;
use Jenssegers\Agent\Agent;
use Laravel\Sanctum\PersonalAccessToken;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class SessionController extends Controller
{
    public function index()
    {
        $getSessions = function () {
            // ✅ ទាញយក session ទាំងអស់
            $sessions = Session::with('user')
                ->orderByDesc('last_activity')
                ->paginate(10);

            // ✅ Decode payload និងយក previous URL
            foreach ($sessions as $session) {
                try {
                    $decoded = $this->decodePayload($session->payload);
                    $session->decoded_payload = $decoded['data'];
               
                    $session->location = $this->getLocationFromIp($session->ip_address);
                    $session->agent_info = $this->parseUserAgent($session->user_agent);
                    $session->last_active_human = \Carbon\Carbon::createFromTimestamp($session->last_activity)->diffForHumans();
                    $session->is_current_device = $session->id === request()->session()->getId();
                } catch (\Exception $e) {
                    $session->decoded_payload = null;
                    $session->previous_url = null;
                }
            }
            return $sessions;
        };

        return Inertia::render('Profile/MySessions', [
            'sessions' => Inertia::defer($getSessions)
        ]);
    }



    public function LoginHistory(Request $request)
    {
        $user = $request->user();
        // 🧩 Sessions (Browser)
        $sessions = Session::where('user_id', $user->id)
            ->orderByDesc('last_activity')
            ->get()
            ->map(function ($session) {
                $agent = new Agent();
                $agent->setUserAgent($session->user_agent);
                return [
                    'type' => 'web',
                    'device' => $agent->device() ?: 'Unknown Device',
                    'browser' => $agent->browser(),
                    'platform' => $agent->platform(),
                    'ip' => $session->ip_address,
                    'last_active' => date('Y-m-d H:i:s', $session->last_activity),
                    'is_current' => $session->id === session()->getId(),
                ];
            });

        // 🔑 Tokens (Mobile App / API)
        $tokens = PersonalAccessToken::where('tokenable_id', $user->id)
            ->orderByDesc('created_at')
            ->get()
            ->map(function ($token) {
                $agent = new Agent();
                $agent->setUserAgent($token->name); // ប្រសិនបើអ្នកបញ្ចូល UA នៅក្នុង token name
                return [
                    'type' => 'api',
                    'device' => $agent->device() ?: 'Mobile App',
                    'browser' => $agent->browser() ?: 'API Client',
                    'platform' => $agent->platform() ?: 'Unknown',
                    'ip' => $token->ip ?? 'N/A',
                    'last_active' => $token->last_used_at,
                    'created_at' => $token->created_at,
                ];
            });

        // 🧠 រួមទាំងពីរជាមួយគ្នា
        $history = $sessions->merge($tokens)->sortByDesc('last_active')->values();

        return response()->json([
            'user' => [
                'name' => $user->name,
                'email' => $user->email,
                'avatar' => $user->userInformation && $user->userInformation->avatar
                    ? Storage::url($user->userInformation->avatar)
                    : url('/default-avatar.png'),
            ],
            'history' => $history,
        ]);
    }



    public function logout(Request $request)
    {
        // លុបតែ Token បច្ចុប្បន្ន
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out successfully']);
    }
    public function logoutAll(Request $request)
    {
        $request->user()->tokens()->delete();

        return response()->json(['message' => 'Logged out from all devices']);
    }

    


    // ✅ ពិនិត្យ Tokens របស់អ្នកប្រើប្រាស់
    public function myTokens(Request $request)
    {
        $user = $request->user();
        $tokens = PersonalAccessToken::where('tokenable_id', $user->id)
            ->where('tokenable_type', get_class($user))
            ->get(['id', 'name', 'last_used_at', 'created_at']);

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'avatar' => $user->userInformation && $user->userInformation->avatar
                    ? Storage::url($user->userInformation->avatar)
                    : url('/default-avatar.png'),
            ],
            'tokens' => $tokens,
        ]);
    }

    // ✅ Logout (លុប Token តែមួយ)
    public function revokeToken(Request $request, $id)
    {
        $token = PersonalAccessToken::findOrFail($id);

        // តែម្ដងចំណាំ៖ មិនអនុញ្ញាតឲ្យលុប Token របស់អ្នកដទៃ
        if ($token->tokenable_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $token->delete();
        return response()->json(['message' => 'Token revoked successfully']);
    }

    // ✅ Logout ពេញ (លុបទាំងអស់)
    public function revokeAllTokens(Request $request)
    {
        $user = $request->user();
        $user->tokens()->delete();

        return response()->json(['message' => 'All tokens revoked. Logged out from all devices.']);
    }


    protected function decodePayload($payload)
    {
        try {
            $decoded = unserialize(base64_decode($payload));
            $previousUrl = $decoded['_previous']['url'] ?? null;
            $token = $decoded['_token'] ?? null;
            return [
                'data' => $decoded,
                'previous_url' => $previousUrl,
                'token' => $token,
            ];
        } catch (\Throwable $e) {
            return [
                'data' => null,
                'previous_url' => null,
                'token' => null,
            ];
        }
    }

    private function getLocationFromIp($ip)
    {
        try {
            // Localhost IP → never lookup
            if ($ip === '127.0.0.1' || $ip === '::1') {
                return $this->emptyLocation();
            }

            /* =======================
         1) FIRST TRY → ipapi.co
        ======================== */
            $raw = @file_get_contents("https://ipapi.co/{$ip}/json/");

            if ($raw) {
                $data = json_decode($raw, true);

                if ($data && !isset($data['error'])) {
                    return [
                        'source'            => 'ipapi.co',
                        'raw'               => $raw,
                        'ip'                => $data['ip'] ?? null,
                        'city'              => $data['city'] ?? null,
                        'region'            => $data['region'] ?? null,
                        'region_code'       => $data['region_code'] ?? null,
                        'country'           => $data['country_name'] ?? null,
                        'country_code'      => $data['country'] ?? null,
                        'country_iso3'      => $data['country_code_iso3'] ?? null,
                        'capital'           => $data['country_capital'] ?? null,
                        'tld'               => $data['country_tld'] ?? null,
                        'continent'         => $data['continent_code'] ?? null,
                        'latitude'          => $data['latitude'] ?? null,
                        'longitude'         => $data['longitude'] ?? null,
                        'timezone'          => $data['timezone'] ?? null,
                        'utc_offset'        => $data['utc_offset'] ?? null,
                        'currency'          => $data['currency'] ?? null,
                        'currency_name'     => $data['currency_name'] ?? null,
                        'languages'         => $data['languages'] ?? null,
                        'asn'               => $data['asn'] ?? null,
                        'org'               => $data['org'] ?? null,
                    ];
                }
            }

            /* =======================
         2) FALLBACK → ip-api.com
        ======================== */
            $raw2 = @file_get_contents("http://ip-api.com/json/{$ip}?fields=status,country,countryCode,city,region,regionName,lat,lon,timezone,isp,org,as,query");

            if ($raw2) {
                $d = json_decode($raw2, true);

                if ($d && $d['status'] === 'success') {
                    return [
                        'source'        => 'ip-api.com',
                        'raw'           => $raw2,
                        'ip'            => $d['query'] ?? null,
                        'city'          => $d['city'] ?? null,
                        'region'        => $d['regionName'] ?? null,
                        'region_code'   => $d['region'] ?? null,
                        'country'       => $d['country'] ?? null,
                        'country_code'  => $d['countryCode'] ?? null,
                        'continent'     => null, // ip-api doesn't provide
                        'latitude'      => $d['lat'] ?? null,
                        'longitude'     => $d['lon'] ?? null,
                        'timezone'      => $d['timezone'] ?? null,
                        'asn'           => $d['as'] ?? null,
                        'org'           => $d['isp'] ?? null,
                    ];
                }
            }

            // If both fail → empty fallback
            return $this->emptyLocation();
        } catch (\Throwable $e) {
            return $this->emptyLocation();
        }
    }

    // fallback clean
    private function emptyLocation()
    {
        return [


            'ip' => null,
            'city' => null,
            'region' => null,
            'region_code' => null,
            'country' => null,
            'country_code' => null,
            'country_iso3' => null,
            'capital' => null,
            'tld' => null,
            'continent' => null,
            'latitude' => null,
            'longitude' => null,
            'timezone' => null,
            'utc_offset' => null,
            'currency' => null,
            'currency_name' => null,
            'languages' => null,
            'asn' => null,
            'org' => null,
        ];
    }



    protected function parseUserAgent($userAgentString)
    {
        $agent = new Agent();
        $agent->setUserAgent($userAgentString);

        return [
            'browser' => $agent->browser(),             // Chrome, Safari, Firefox...
            'browser_version' => $agent->version($agent->browser()),
            'platform' => $agent->platform(),           // Windows, macOS, Android...
            'platform_version' => $agent->version($agent->platform()),
            'device' => $agent->device(),               // iPhone, Galaxy S21, Desktop...
            'is_mobile' => $agent->isMobile(),
            'is_tablet' => $agent->isTablet(),
            'is_desktop' => $agent->isDesktop(),
            'is_bot' => $agent->isRobot(),


            
            
            'languages' =>  $agent->languages(),



        ];
    }




    public function show($id)
    {
        $session = Session::with('user')->findOrFail($id);
        return response()->json($session);
    }

    public function MySessions(Request $request)
    {
        $user = $request->user();
        $currentSessionId = $request->session()->getId(); // current session ID

        $sessions = Session::where('user_id', $user->id)
            ->orderByDesc('last_activity')
            ->paginate(10);

        foreach ($sessions as $session) {
            try {
                // Decode payload data
                $decoded = $this->decodePayload($session->payload);
                $session->decoded_payload = $decoded['data'] ?? null;

                // Detect user agent info (browser, OS, device)
                $session->agent_info = $this->parseUserAgent($session->user_agent);

                // Detect location from IP
                $session->location = $this->getLocationFromIp($session->ip_address);

                // Mark current session
                $session->is_current_device = $session->id === $currentSessionId;

                // Optional: Show readable label
                $session->device_label = $session->is_current_device
                    ? 'This device'
                    : 'Other device';
            } catch (\Exception $e) {
                $session->decoded_payload = null;
                $session->agent_info = null;
                $session->location = null;
                $session->is_current_device = false;
            }
        }

        return response()->json($sessions);
    }



    public function destroy($id)
    {
        $session = Session::findOrFail($id);
        $session->delete();
        return response()->json(['message' => 'Session deleted successfully']);
    }


    /**
     * Terminate all other sessions for the user.
     */
    public function clearAll(Request $request)
    {
        Session::where('user_id', $request->user()->id)
            ->where('id', '!=', $request->session()->getId())
            ->delete();

        return response()->json(['message' => 'Other sessions cleared']);
    }


}
