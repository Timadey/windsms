<?php

namespace App\Listeners;

use App\Models\KnownDevice;
use App\Notifications\NewSignIn;
use Illuminate\Auth\Events\Login;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;

/**
 * Emails people when their account is used from a browser it has not been
 * used from before. The first one ever is theirs, so that is only noted.
 */
class NoticeNewDevice
{
    public const COOKIE = 'windsms_device';

    private const TWO_YEARS = 60 * 24 * 730;

    public function __construct(private Request $request) {}

    public function handle(Login $event): void
    {
        $token = $this->request->cookie(self::COOKIE);
        $token = is_string($token) && $token !== '' ? $token : Str::random(40);
        // Set again each time, so a browser in use is never forgotten.
        Cookie::queue(self::COOKIE, $token, self::TWO_YEARS);

        $first = KnownDevice::where('user_id', $event->user->getKey())->doesntExist();
        $name = self::describe((string) $this->request->userAgent());
        $device = KnownDevice::firstOrCreate(['user_id' => $event->user->getKey(), 'token_hash' => hash('sha256', $token)], ['name' => $name]);

        if ($device->wasRecentlyCreated && ! $first) {
            $event->user->notify(new NewSignIn($name));
        }
    }

    /** "Chrome on Android" */
    public static function describe(string $agent): string
    {
        $find = function (array $names) use ($agent): ?string {
            foreach ($names as $pattern => $name) {
                if (preg_match("~{$pattern}~i", $agent)) {
                    return $name;
                }
            }

            return null;
        };

        // Most browsers also claim to be Chrome or Safari, so those go last.
        $browser = $find([
            'edg(e|a|ios)?/' => 'Edge', 'opr/|opera|opios' => 'Opera', 'samsungbrowser' => 'Samsung Internet', 'ucbrowser' => 'UC Browser',
            'firefox|fxios' => 'Firefox', 'chrome|crios' => 'Chrome', 'safari' => 'Safari',
        ]) ?? 'A browser';
        $system = $find([
            'iphone' => 'iPhone', 'ipad' => 'iPad', 'android' => 'Android', 'windows' => 'Windows', 'mac os' => 'Mac', 'cros' => 'Chromebook', 'linux' => 'Linux',
        ]);

        return $system ? "{$browser} on {$system}" : $browser;
    }
}
