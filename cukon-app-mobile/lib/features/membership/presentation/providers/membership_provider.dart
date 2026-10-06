import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../auth/presentation/auth_provider.dart';
import '../../data/membership_repository.dart';
import '../../data/models/membership_model.dart';

final membershipRepositoryProvider = Provider<MembershipRepository>((ref) {
  return MembershipRepository(ref.watch(dioClientProvider));
});

class MembershipsState {
  final bool isLoading;
  final String? error;
  final List<Membership> list;

  const MembershipsState({
    this.isLoading = false,
    this.error,
    this.list = const [],
  });

  MembershipsState copyWith({
    bool? isLoading,
    String? error,
    List<Membership>? list,
  }) {
    return MembershipsState(
      isLoading: isLoading ?? this.isLoading,
      error: error,
      list: list ?? this.list,
    );
  }
}

class MembershipsNotifier extends Notifier<MembershipsState> {
  @override
  MembershipsState build() {
    Future.microtask(() => fetchMemberships());
    return const MembershipsState(isLoading: true);
  }

  Future<void> fetchMemberships() async {
    state = state.copyWith(isLoading: true, error: null);
    try {
      final repo = ref.read(membershipRepositoryProvider);
      final list = await repo.getMemberships();
      state = state.copyWith(isLoading: false, list: list);
    } catch (e) {
      state = state.copyWith(
        isLoading: false,
        error: e.toString().replaceAll('Exception: ', ''),
      );
    }
  }
}

final membershipsProvider =
    NotifierProvider<MembershipsNotifier, MembershipsState>(() {
      return MembershipsNotifier();
    });

class MyMembershipState {
  final bool isLoading;
  final String? error;
  final UserMembership? membership;

  const MyMembershipState({
    this.isLoading = false,
    this.error,
    this.membership,
  });

  bool get isActive => membership != null && membership!.isActive;

  MyMembershipState copyWith({
    bool? isLoading,
    String? error,
    UserMembership? membership,
    bool clearMembership = false,
  }) {
    return MyMembershipState(
      isLoading: isLoading ?? this.isLoading,
      error: error,
      membership: clearMembership ? null : (membership ?? this.membership),
    );
  }
}

class MyMembershipNotifier extends Notifier<MyMembershipState> {
  @override
  MyMembershipState build() {
    Future.microtask(() => fetchMyMembership());
    return const MyMembershipState(isLoading: true);
  }

  Future<void> fetchMyMembership() async {
    state = state.copyWith(isLoading: true, error: null);
    try {
      final repo = ref.read(membershipRepositoryProvider);
      final membership = await repo.getMyMembership();
      state = state.copyWith(
        isLoading: false,
        membership: membership,
        clearMembership: membership == null,
      );
    } catch (e) {
      state = state.copyWith(
        isLoading: false,
        error: e.toString().replaceAll('Exception: ', ''),
      );
    }
  }

  Future<UserMembership> subscribe(int membershipId) async {
    state = state.copyWith(isLoading: true, error: null);
    try {
      final repo = ref.read(membershipRepositoryProvider);
      final updated = await repo.subscribe(membershipId);
      state = state.copyWith(isLoading: false, membership: updated);
      return updated;
    } catch (e) {
      final errorMsg = e.toString().replaceAll('Exception: ', '');
      state = state.copyWith(isLoading: false, error: errorMsg);
      throw Exception(errorMsg);
    }
  }
}

final myMembershipProvider =
    NotifierProvider<MyMembershipNotifier, MyMembershipState>(() {
      return MyMembershipNotifier();
    });

/// Helper function for subscribing to a membership package.
Future<UserMembership> subscribeMembership(WidgetRef ref, int membershipId) {
  return ref.read(myMembershipProvider.notifier).subscribe(membershipId);
}
