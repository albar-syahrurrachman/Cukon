abstract class AuthRepository {
  Future<({String token, Map<String, dynamic> user, bool mustChangePassword})>
  login(String identifier, String password);

  Future<({String token, Map<String, dynamic> user})> register(
    String name,
    String phone,
    String email,
    String password,
  );

  Future<({String token, Map<String, dynamic> user})> verifyOtp(
    String phone,
    String otpCode,
  );

  Future<void> logout();

  Future<void> logoutAll();

  Future<String?> createSsoTicket();

  Future<void> loginViaSso(String ticket);

  Future<void> forgotPassword(String email);

  Future<void> requestPasswordResetOtp(String phone);

  Future<void> resetPasswordViaPhone(
    String phone,
    String otpCode,
    String newPassword,
  );

  Future<void> resetPassword(
    String email,
    String otp,
    String password,
    String passwordConfirmation,
  );

  Future<({String token, Map<String, dynamic> user})> enforceChangePassword(
    String email,
    String currentPassword,
    String newPassword,
    String confirmPassword,
  );
}
