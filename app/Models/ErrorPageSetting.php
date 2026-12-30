<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ErrorPageSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'status_code',
        'title',
        'subtitle',
        'badge_text',
        'message',
        'theme_color',
        'media_type',
        'image_path',
        'image_url',
        'video_path',
        'video_url',
        'video_autoplay',
        'video_loop',
        'video_muted',
        'video_controls',
        'primary_button_text',
        'primary_button_url',
        'secondary_button_text',
        'secondary_button_url',
        'show_quick_links',
        'show_support_contact',
        'support_email',
        'is_active',
        'custom_html',
    ];

    protected function casts(): array
    {
        return [
            'status_code' => 'integer',
            'video_autoplay' => 'boolean',
            'video_loop' => 'boolean',
            'video_muted' => 'boolean',
            'video_controls' => 'boolean',
            'show_quick_links' => 'boolean',
            'show_support_contact' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Resolve the active display image URL (uploaded storage file, explicit URL, or fallback asset).
     */
    public function getDisplayImageUrlAttribute(): string
    {
        if ($this->image_path && Storage::disk('public')->exists($this->image_path)) {
            return asset('storage/' . $this->image_path);
        }

        if (!empty($this->image_url)) {
            return $this->image_url;
        }

        return asset('images/errors/' . $this->status_code . '.jpg');
    }

    /**
     * Resolve the active display video URL.
     */
    public function getDisplayVideoUrlAttribute(): ?string
    {
        if ($this->video_path && Storage::disk('public')->exists($this->video_path)) {
            return asset('storage/' . $this->video_path);
        }

        return $this->video_url;
    }

    /**
     * Determine if video is an external embed (YouTube / Vimeo / iframe).
     */
    public function isEmbedVideo(): bool
    {
        $url = $this->display_video_url;
        if (!$url) {
            return false;
        }

        return str_contains($url, 'youtube.com') 
            || str_contains($url, 'youtu.be') 
            || str_contains($url, 'vimeo.com') 
            || str_contains($url, '<iframe');
    }

    /**
     * Fetch configuration for a given HTTP status code with multi-tier fault tolerance.
     * Guaranteed never to throw an exception even if the database is offline.
     */
    public static function getForCode(int $code): self
    {
        try {
            if (Schema::hasTable('error_page_settings')) {
                $setting = Cache::remember("error_page_setting_{$code}", 3600, function () use ($code) {
                    return self::where('status_code', $code)->where('is_active', true)->first();
                });

                if ($setting) {
                    return $setting;
                }
            }
        } catch (Throwable) {
            // Database is unreachable or throwing errors - fall through to built-in definition
        }

        return self::makeDefault($code);
    }

    /**
     * Generate an in-memory instance with rich defaults for any status code.
     */
    public static function makeDefault(int $code): self
    {
        $defs = self::defaultDefinitions();
        $data = $defs[$code] ?? [
            'status_code' => $code,
            'title' => "Unexpected HTTP {$code} Condition",
            'subtitle' => "HTTP {$code} • System Alert",
            'badge_text' => "HTTP {$code}",
            'message' => "The enterprise server encountered an unexpected situation processing your request.",
            'theme_color' => '#6366f1',
            'media_type' => 'image',
            'image_url' => asset('images/errors/500.jpg'),
            'primary_button_text' => 'Return to Dashboard',
            'primary_button_url' => '/dashboard',
            'secondary_button_text' => 'Go Back',
            'secondary_button_url' => null,
            'show_quick_links' => true,
            'show_support_contact' => true,
            'support_email' => 'support@enterprisepro.local',
            'is_active' => true,
        ];

        $instance = new self();
        $instance->forceFill($data);
        return $instance;
    }

    /**
     * Built-in default definitions for all major HTTP error codes.
     */
    public static function defaultDefinitions(): array
    {
        return [
            404 => [
                'status_code' => 404,
                'title' => 'Resource Relocated or Missing in Pipeline',
                'subtitle' => 'HTTP 404 • Page Not Found',
                'badge_text' => '404: RESOURCE_NOT_FOUND',
                'message' => 'The requested ERP screen, deal record, or ledger transaction could not be located. It may have been archived, converted, or the URL address was altered.',
                'theme_color' => '#06b6d4',
                'media_type' => 'image',
                'image_url' => '/images/errors/404.jpg',
                'primary_button_text' => 'Return to Dashboard',
                'primary_button_url' => '/dashboard',
                'secondary_button_text' => 'Previous Screen',
                'secondary_button_url' => null,
                'show_quick_links' => true,
                'show_support_contact' => true,
                'support_email' => 'support@enterprisepro.local',
                'is_active' => true,
            ],
            403 => [
                'status_code' => 403,
                'title' => 'Security Perimeter Access Denied',
                'subtitle' => 'HTTP 403 • Authorization Required',
                'badge_text' => '403: ACCESS_FORBIDDEN',
                'message' => 'Your authenticated account does not hold the granular RBAC permissions required to interact with this corporate ledger record or administrative facility.',
                'theme_color' => '#f59e0b',
                'media_type' => 'image',
                'image_url' => '/images/errors/403.jpg',
                'primary_button_text' => 'Back to Safe Zone',
                'primary_button_url' => '/dashboard',
                'secondary_button_text' => 'View System Guide',
                'secondary_button_url' => '/guide',
                'show_quick_links' => true,
                'show_support_contact' => true,
                'support_email' => 'security@enterprisepro.local',
                'is_active' => true,
            ],
            401 => [
                'status_code' => 401,
                'title' => 'Authentication Credentials Required',
                'subtitle' => 'HTTP 401 • Unauthorized Session',
                'badge_text' => '401: AUTH_REQUIRED',
                'message' => 'This corporate portal requires verified operator credentials. Please log in with your authorized corporate SSO or password to proceed.',
                'theme_color' => '#8b5cf6',
                'media_type' => 'image',
                'image_url' => '/images/errors/401.jpg',
                'primary_button_text' => 'Log In to ERP',
                'primary_button_url' => '/login',
                'secondary_button_text' => 'Back to Dashboard',
                'secondary_button_url' => '/dashboard',
                'show_quick_links' => false,
                'show_support_contact' => true,
                'support_email' => 'support@enterprisepro.local',
                'is_active' => true,
            ],
            419 => [
                'status_code' => 419,
                'title' => 'Security Token Expired Due to Inactivity',
                'subtitle' => 'HTTP 419 • CSRF Validation Timeout',
                'badge_text' => '419: SESSION_EXPIRED',
                'message' => 'Your protected session token has timed out for data integrity compliance. Please refresh the page or re-authenticate to safely continue.',
                'theme_color' => '#eab308',
                'media_type' => 'image',
                'image_url' => '/images/errors/419.jpg',
                'primary_button_text' => 'Refresh Page & Re-authenticate',
                'primary_button_url' => '/login',
                'secondary_button_text' => 'Return to Dashboard',
                'secondary_button_url' => '/dashboard',
                'show_quick_links' => true,
                'show_support_contact' => true,
                'support_email' => 'support@enterprisepro.local',
                'is_active' => true,
            ],
            429 => [
                'status_code' => 429,
                'title' => 'API Rate Limit Threshold Reached',
                'subtitle' => 'HTTP 429 • Traffic Throttling Engaged',
                'badge_text' => '429: TOO_MANY_REQUESTS',
                'message' => 'Automated rate throttling was triggered to preserve high-availability database performance. Please wait a brief moment before re-submitting.',
                'theme_color' => '#f97316',
                'media_type' => 'image',
                'image_url' => '/images/errors/429.jpg',
                'primary_button_text' => 'Back to Dashboard',
                'primary_button_url' => '/dashboard',
                'secondary_button_text' => 'Retry Action',
                'secondary_button_url' => null,
                'show_quick_links' => true,
                'show_support_contact' => true,
                'support_email' => 'ops@enterprisepro.local',
                'is_active' => true,
            ],
            500 => [
                'status_code' => 500,
                'title' => 'Internal Mainframe Anomaly Detected',
                'subtitle' => 'HTTP 500 • Server Execution Interrupted',
                'badge_text' => '500: INTERNAL_SERVER_ERROR',
                'message' => 'Our system telemetry has captured an unhandled anomaly during execution. The technical operations group has received the incident diagnostics.',
                'theme_color' => '#ec4899',
                'media_type' => 'image',
                'image_url' => '/images/errors/500.jpg',
                'primary_button_text' => 'Return to Safety (Dashboard)',
                'primary_button_url' => '/dashboard',
                'secondary_button_text' => 'Check System Guide',
                'secondary_button_url' => '/guide',
                'show_quick_links' => true,
                'show_support_contact' => true,
                'support_email' => 'incident-response@enterprisepro.local',
                'is_active' => true,
            ],
            503 => [
                'status_code' => 503,
                'title' => 'Scheduled System Optimization in Progress',
                'subtitle' => 'HTTP 503 • Service Temporarily Offline',
                'badge_text' => '503: MAINTENANCE_ACTIVE',
                'message' => 'The ERP database cluster is undergoing scheduled maintenance, schema migration, or ledger re-indexing. Standard operations will resume shortly.',
                'theme_color' => '#10b981',
                'media_type' => 'image',
                'image_url' => '/images/errors/503.jpg',
                'primary_button_text' => 'Check Service Health',
                'primary_button_url' => '/dashboard',
                'secondary_button_text' => 'Contact DevOps Team',
                'secondary_button_url' => 'mailto:devops@enterprisepro.local',
                'show_quick_links' => false,
                'show_support_contact' => true,
                'support_email' => 'devops@enterprisepro.local',
                'is_active' => true,
            ],
        ];
    }
}
