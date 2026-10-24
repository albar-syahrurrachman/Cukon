<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\EnforceChangePasswordRequest;
use App\Http\Requests\ForgotPasswordRequest;
use App\Http\Requests\ForgotPasswordPhoneRequest;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterCustomerRequest;
use App\Http\Requests\RegisterEmailRequest;
use App\Http\Requests\ResetPasswordRequest;
use App\Http\Requests\ResetPasswordPhoneRequest;
use App\Http\Requests\VerifyOtpRequest;
use App\Models\User;
use App\Http\Resources\UserResource;
use App\Services\AuthService;
use App\Services\HubAuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Password;
use RuntimeException;

class AuthController extends Controller
{
    public function __construct(
        private readonly AuthService $authService,
        private readonly HubAuthService $hubAuthService,
    ) {}

    public function register(RegisterCustomerRequest $request): JsonResponse
    {
        try {
            $result = $this->authService->register($request->validated());
        } catch (RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'token' => $result['token'],
                'user' => new UserResource($result['user']),
            ],
            'message' => 'Akun berhasil dibuat, selamat datang di CUKON.',
        ], Response::HTTP_CREATED);
    }

    public function verifyOtp(VerifyOtpRequest $request): JsonResponse
    {
        try {
            $result = $this->authService->verifyOtp(
                $request->validated('phone'),
                $request->validated('otp_code'),
            );
        } catch (RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'token' => $result['token'],
                'user' => new UserResource($result['user']),
            ],
            'message' => 'Verifikasi berhasil, selamat datang di CUKON.',
        ]);
    }

    public function registerEmail(RegisterEmailRequest $request): JsonResponse
    {
        $result = $this->authService->registerEmail($request->validated());

        return response()->json([
            'success' => true,
            'data' => [
                'token' => $result['token'],
                'user' => new UserResource($result['user']),
            ],
            'message' => 'Akun berhasil dibuat, selamat datang di CUKON.',
        ], Response::HTTP_CREATED);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        try {
            $result = $this->authService->login($request->validated());
        } catch (RuntimeException $e) {
            $msg = $e->getMessage();
            $status = str_contains($msg, 'belum terdaftar')
                ? Response::HTTP_NOT_FOUND
                : Response::HTTP_UNAUTHORIZED;

            return response()->json([
                'success' => false,
                'message' => $msg,
            ], $status);
        }

        if (! empty($result['must_change_password'])) {
            return response()->json([
                'success' => false,
                'data' => [
                    'must_change_password' => true,
                    'user' => new UserResource($result['user']),
                ],
                'message' => 'Anda harus mengganti password sebelum melanjutkan.',
            ], Response::HTTP_FORBIDDEN);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'token' => $result['token'],
                'user' => new UserResource($result['user']),
            ],
            'message' => 'Login berhasil.',
        ]);
    }

    public function purgeUserInternal(Request $request): JsonResponse
    {
        $expectedSecret = config('services.hub_auth.internal_secret')
            ?: env('HUB_AUTH_INTERNAL_SECRET');
        $providedSecret = $request->header('X-Internal-Secret');

        if (
            ! is_string($expectedSecret)
            || trim($expectedSecret) === ''
            || ! is_string($providedSecret)
            || ! hash_equals($expectedSecret, $providedSecret)
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized: Invalid internal secret',
            ], Response::HTTP_FORBIDDEN);
        }

        $request->validate([
            'uuid' => ['required', 'string'],
        ]);

        $user = User::where('uuid', $request->input('uuid'))->first();
        if (! $user) {
            return response()->json([
                'success' => true,
                'message' => 'User tidak ditemukan di CUKON (sudah bersih).',
            ]);
        }

        $user->tokens()->delete();
        if ($user->customerProfile) {
            $user->customerProfile->delete();
        }
        $user->delete();

        return response()->json([
            'success' => true,
            'message' => 'User lokal CUKON berhasil dibersihkan.',
        ]);
    }

    public function logout(): JsonResponse
    {
        $this->authService->logout(auth()->user());

        return response()->json([
            'success' => true,
            'data' => null,
            'message' => 'Berhasil logout.',
        ]);
    }

    public function logoutAll(): JsonResponse
    {
        $this->authService->logoutAll(auth()->user());

        return response()->json([
            'success' => true,
            'data' => null,
            'message' => 'Berhasil keluar dari semua perangkat.',
        ]);
    }

    public function createSsoTicket(): JsonResponse
    {
        $user = auth()->user();
        if (empty($user->uuid)) {
            return response()->json([
                'success' => false,
                'message' => 'Akun belum terhubung dengan Hub Auth.',
            ], 400);
        }

        $result = $this->hubAuthService->createSsoTicket($user->uuid);

        if (! $result['success']) {
            return response()->json([
                'success' => false,
                'message' => $result['message'],
            ], $result['status'] ?? 500);
        }

        return response()->json([
            'success' => true,
            'ticket' => $result['ticket'],
            'expires_in' => $result['expires_in'],
            'message' => 'Tiket SSO berhasil dibuat.',
        ]);
    }

    public function loginViaSso(Request $request): JsonResponse
    {
        $request->validate([
            'ticket' => 'required|string',
        ]);

        try {
            $data = $this->authService->loginViaSsoTicket($request->ticket);

            return response()->json([
                'success' => true,
                'data' => $data,
                'message' => 'Login SSO berhasil.',
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        $status = $this->authService->forgotPassword($request->validated('email'));

        if ($status !== Password::RESET_LINK_SENT) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengirim kode OTP reset password.',
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        return response()->json([
            'success' => true,
            'data' => null,
            'message' => 'Kode OTP reset password telah dikirim ke email Anda.',
        ]);
    }

    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        try {
            $this->authService->resetPassword($request->validated());
        } catch (RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return response()->json([
            'success' => true,
            'data' => null,
            'message' => 'Password berhasil direset. Silakan login dengan password baru.',
        ]);
    }

    public function forgotPasswordPhone(ForgotPasswordPhoneRequest $request): JsonResponse
    {
        try {
            $this->authService->requestPasswordResetOtp($request->validated('phone'));
        } catch (RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return response()->json([
            'success' => true,
            'data' => null,
            'message' => 'Kode OTP telah dikirim ke WhatsApp Anda.',
        ]);
    }

    public function resetPasswordPhone(ResetPasswordPhoneRequest $request): JsonResponse
    {
        try {
            $this->authService->resetPasswordViaPhone($request->validated());
        } catch (RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return response()->json([
            'success' => true,
            'data' => null,
            'message' => 'Password berhasil direset. Silakan login dengan password baru.',
        ]);
    }

    public function enforceChangePassword(EnforceChangePasswordRequest $request): JsonResponse
    {
        try {
            $result = $this->authService->enforceChangePassword($request->validated());
        } catch (RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'token' => $result['token'],
                'user' => new UserResource($result['user']),
            ],
            'message' => 'Password berhasil diganti.',
        ]);
    }
}
