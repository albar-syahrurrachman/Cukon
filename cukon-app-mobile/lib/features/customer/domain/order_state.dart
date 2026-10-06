sealed class OrderState {}

class OrderInitial extends OrderState {}

class OrderCreating extends OrderState {}

class OrderCreated extends OrderState {
  final Map<String, dynamic> order;
  OrderCreated(this.order);
}

class OrderError extends OrderState {
  final String message;
  OrderError(this.message);
}
