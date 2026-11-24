class ApiEndpoints {
  ApiEndpoints._();

  static String get baseUrl {
    const envUrl = String.fromEnvironment('API_URL');
    if (envUrl.isNotEmpty) return envUrl;

    // fallback sekarang mengarah ke production untuk SEMUA platform
    return 'https://cukon.cgn.my.id/api/v1';
  }

  static const String hubAuthBaseUrl = 'https://hubauth.cgn.my.id/api/v1';
  static const String hubLogin = '$hubAuthBaseUrl/login';
  static const String hubCustomerProfile = '$hubAuthBaseUrl/customer/profile';

  static const String registerPhone = '/auth/register';
  static const String verifyOtp = '/auth/verify-otp';
  static const String registerEmail = '/auth/register-email';
  static const String login = '/auth/login';
  static const String logout = '/auth/logout';
  static const String logoutAll = '/auth/logout-all';
  static const String ssoCreateTicket = '/auth/sso/create-ticket';
  static const String ssoExchange = '/auth/sso/exchange';
  static const String forgotPassword = '/auth/forgot-password';
  static const String resetPassword = '/auth/reset-password';
  static const String forgotPasswordPhone = '/auth/forgot-password-phone';
  static const String resetPasswordPhone = '/auth/reset-password-phone';
  static const String enforceChangePassword = '/auth/enforce-change-password';
  static const String catalog = '/customer/services';
  static const String estimateOrder = '/customer/orders/estimate';
  static const String createOrder = '/customer/orders';
  static const String barberAccept = '/barber/orders';
  static const String barberUpdateStatus = '/barber/orders';
  static const String barberAvailability = '/barber/availability';
  static const String barberProfile = '/barber/profile';
  static const String barberProfilePhoto = '/barber/profile/photo';
  static const String cancelCustomerOrder = '/customer/orders';
  static const String cancelBarberOrder = '/barber/orders';
  static const String customerProfile = '/customer/profile';
  static const String customerAddresses = '/customer/addresses';
  static String customerAddress(int id) => '/customer/addresses/$id';
  static const String customerDevices = '/customer/devices';
  static String customerDevice(int id) => '/customer/devices/$id';
  static const String customerHubAuthProfileUpdate =
      '/customer/profile/hub-auth';
  static const String customerChangePassword = '/api/v1/change-password';
  static const String customerProfileEmailRequest =
      '/customer/profile/email/request';
  static const String customerProfileEmailConfirm =
      '/customer/profile/email/confirm';
  static const String customerProfilePhoneRequest = '/request-phone-change';
  static const String customerProfilePhoneConfirm = '/confirm-phone-change';
  static const String customerLoyalty = '/customer/loyalty';
  static const String barberWallet = '/barber/wallet';
  static String createReview(int orderId) => '/customer/orders/$orderId/review';
  static String barberReviews(int barberId) => '/barbers/$barberId/reviews';
  static const String memberships = '/customer/memberships';
  static const String myMembership = '/customer/memberships/my';
  static String subscribeMembership(int id) =>
      '/customer/memberships/$id/subscribe';
  static const String barberLocationSync = '/barber/location/sync';
  static String barberOrderLocation(int id) => '/barber/orders/$id/location';
}
