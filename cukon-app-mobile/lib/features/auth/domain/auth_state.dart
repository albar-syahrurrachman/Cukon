sealed class AuthState {
  const AuthState();
}

class AuthInitial extends AuthState {
  const AuthInitial();
}

class AuthLoading extends AuthState {
  final bool isInitializing;
  const AuthLoading({this.isInitializing = false});
}

class AuthSuccess extends AuthState {
  final String token;
  final Map<String, dynamic> user;

  const AuthSuccess({required this.token, required this.user});
}

class AuthRegistrationSuccess extends AuthState {
  final String identifier;

  const AuthRegistrationSuccess(this.identifier);
}

class AuthError extends AuthState {
  final String message;

  const AuthError(this.message);
}

class AuthIdle extends AuthState {
  const AuthIdle();
}

class PasswordResetSent extends AuthState {
  const PasswordResetSent();
}

class PasswordResetOtpSent extends AuthState {
  final String phone;

  const PasswordResetOtpSent(this.phone);
}

class PasswordResetSuccess extends AuthState {
  const PasswordResetSuccess();
}

class AuthRequiresPasswordChange extends AuthState {
  final String email;

  const AuthRequiresPasswordChange(this.email);
}

class AuthOtpRequired extends AuthState {
  final String phone;
  final String otpSentTo;

  const AuthOtpRequired({required this.phone, required this.otpSentTo});
}
