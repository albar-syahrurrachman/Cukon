class PasswordChangeRequiredException implements Exception {
  final String email;

  const PasswordChangeRequiredException(this.email);

  @override
  String toString() => 'PasswordChangeRequiredException(email: $email)';
}
