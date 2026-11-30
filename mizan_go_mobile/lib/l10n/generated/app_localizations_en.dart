// ignore: unused_import
import 'package:intl/intl.dart' as intl;

import 'app_localizations.dart';

// ignore_for_file: type=lint

/// The translations for English (`en`).
class AppLocalizationsEn extends AppLocalizations {
  AppLocalizationsEn([String locale = 'en']) : super(locale);

  @override
  String get languageName => 'English';

  @override
  String get languageTitle => 'Language';

  @override
  String get languageFollowDevice => 'Same as phone';

  @override
  String get commonCancel => 'Cancel';

  @override
  String get commonTryAgain => 'Try again';

  @override
  String get commonNotNow => 'Not now';

  @override
  String get commonLater => 'Later';

  @override
  String get commonSignOut => 'Sign out';

  @override
  String get navHome => 'Home';

  @override
  String get navDashboard => 'Dashboard';

  @override
  String get navRace => 'Race';

  @override
  String get navCallCenter => 'Call Center';

  @override
  String get navProfile => 'My Profile';

  @override
  String navBadgeNew(String label, int count) {
    return '$label, $count new';
  }

  @override
  String get biometricFaceUnlock => 'face unlock';

  @override
  String get biometricFingerprint => 'fingerprint';

  @override
  String get biometricOther => 'biometrics';

  @override
  String get biometricReason => 'Log in to MIZAN';

  @override
  String biometricOfferTitle(String method) {
    return 'Log in with $method?';
  }

  @override
  String biometricOfferBody(String method) {
    return 'Next time, tap the login button and use $method instead of typing your password. You can still use the password.';
  }

  @override
  String biometricUse(String method) {
    return 'Use $method';
  }

  @override
  String get loginNeedHelp => 'Need help? Ask your admin';

  @override
  String get loginWelcomeBack => 'Welcome back';

  @override
  String loginWelcomeBackName(String name) {
    return 'Welcome back, $name';
  }

  @override
  String loginTapToUseBiometric(String method) {
    return 'Tap the button below to log in with $method.';
  }

  @override
  String loginWithBiometric(String method) {
    return 'Log in with $method';
  }

  @override
  String get loginUsePassword => 'Use password instead';

  @override
  String get loginOtherWay => 'Sign in another way';

  @override
  String get loginUsername => 'Username';

  @override
  String get loginUsernameHint => 'Enter username';

  @override
  String get loginUsernameMissing => 'Enter your username.';

  @override
  String get loginPassword => 'Password';

  @override
  String get loginPasswordHint => 'Enter password';

  @override
  String get loginPasswordMissing => 'Enter your password.';

  @override
  String get loginShowPassword => 'Show password';

  @override
  String get loginHidePassword => 'Hide password';

  @override
  String get loginButton => 'Log in';

  @override
  String loginContinueWith(String provider) {
    return 'Continue with $provider';
  }

  @override
  String loginSheetTitle(String provider) {
    return 'Sign in with your $provider account';
  }

  @override
  String get loginWithPassword => 'Sign in with username and password';

  @override
  String loginWithPortal(String provider) {
    return 'Sign in through the $provider portal';
  }

  @override
  String get loginToday => 'TODAY';

  @override
  String get loginHijri => 'HIJRI';

  @override
  String get loginMorning => 'Good\nmorning.';

  @override
  String get loginAfternoon => 'Good\nafternoon.';

  @override
  String get loginDusk => 'Good\nevening.';

  @override
  String get loginNight => 'Good\nevening.';

  @override
  String get loginHello => 'Hello\nthere.';

  @override
  String get loginMorningMonday => 'New week. Make every sale count.';

  @override
  String get loginMorningMessage => 'Fresh start. Make every sale count.';

  @override
  String get loginNoonMessage => 'Halfway there. Keep the pace.';

  @override
  String get loginDuskMessage => 'Wrap up strong before the day closes.';

  @override
  String get loginNightMessage => 'Thanks for today’s work. Rest well.';

  @override
  String get loginPlainMessage => 'Make every sale count.';

  @override
  String get loginBannerRamadan => 'Ramadan: prayer times on Home';

  @override
  String get loginBannerRace => 'Race season: fight for the Top Champions spot';

  @override
  String get loginBannerDashboard => 'Dashboard reports, sorted by category';

  @override
  String get loginBannerChat => 'Need help? Chat with the Call Center';

  @override
  String get authWrongPassword => 'Wrong username or password.';

  @override
  String get authPasswordLoginOff =>
      'Password sign-in is turned off on the server (MOBILE_PASSWORD_LOGIN).';

  @override
  String get authNotRegistered => 'This account is not registered in MIZAN.';

  @override
  String authFailed(int status) {
    return 'Sign-in failed ($status).';
  }

  @override
  String get authWrongNip => 'Wrong NIP or password.';

  @override
  String get authWrongCode =>
      'The authenticator code is wrong or has expired. Try the newest one.';

  @override
  String get authBankLocked =>
      'Too many wrong tries. Your account is locked for 30 minutes.';

  @override
  String get authBankNoAccess =>
      'Your account has no access to MIZAN yet. Please contact IT.';

  @override
  String get authNotEmployee =>
      'Your NIP is not in MIZAN\'s employee data yet. Please contact an admin.';

  @override
  String get authDeactivated =>
      'Your account is deactivated. Please contact an admin.';

  @override
  String get authBankUnavailable =>
      'The Mega Syariah sign-in service can\'t be reached. Please try again.';

  @override
  String get loginNip => 'NIP';

  @override
  String get loginNipHint => 'Your NIP, with or without dots';

  @override
  String get loginNipMissing => 'Enter your NIP.';

  @override
  String get loginCode => 'Authenticator code';

  @override
  String get loginCodeHint => '6 digits from your authenticator app';

  @override
  String get loginCodeMissing => 'Enter the code from your authenticator app.';

  @override
  String get authUseAccount =>
      'This account signs in with its MIZAN username and password.';

  @override
  String get loginNipOrUsername => 'NIP or username';

  @override
  String get loginNipOrUsernameHint =>
      'Your NIP, or the MIZAN username from your admin';

  @override
  String get loginNipOrUsernameMissing => 'Enter your NIP or username.';

  @override
  String authServerUnreachable(String url) {
    return 'Can\'t reach the server at $url.';
  }

  @override
  String get authPageNotOpened =>
      'Couldn\'t open the sign-in page. Please try again.';

  @override
  String get authNotVerified =>
      'The sign-in could not be checked. Please try again.';

  @override
  String get authSessionEnded =>
      'Your session has ended. Please sign in again.';

  @override
  String get signupWaitingTitle => 'Waiting for approval';

  @override
  String get signupTitle => 'Complete your profile';

  @override
  String get signupThanks => 'Thanks!';

  @override
  String signupThanksName(String name) {
    return 'Thanks, $name!';
  }

  @override
  String get signupWaitingMatched =>
      'We found you in the employee data. An admin confirms it, and you get a notification when your account is ready. Until then the app stays locked.';

  @override
  String get signupWaitingSent =>
      'Your profile was sent. An admin checks it, and you get a notification when your account is approved. Until then the app stays locked.';

  @override
  String get signupCheckAgain => 'Check again';

  @override
  String get signupEdit => 'Change my profile';

  @override
  String get signupFormNotLoaded =>
      'Couldn\'t load the form. Check the connection and try again.';

  @override
  String get signupBranch => 'Branch';

  @override
  String get signupBranchSearch => 'Search branch name or code';

  @override
  String get signupBranchHelp => 'Needed when you have no NIP';

  @override
  String get signupChoose => 'Choose';

  @override
  String get signupNameMissing => 'Enter your full name.';

  @override
  String get signupBranchMissing => 'Pick your branch, or enter your NIP.';

  @override
  String get signupOffline =>
      'You\'re offline. Try again when you\'re connected.';

  @override
  String signupNotSent(int status) {
    return 'Couldn\'t send your profile ($status). Please try again.';
  }

  @override
  String get signupRejected => 'Your sign-up was not approved';

  @override
  String get signupRejectedFix => 'Fix your profile and send it again.';

  @override
  String get signupIntro =>
      'You signed in with Google for the first time. Enter your NIP and name as in the employee data, or without a NIP your name and branch. An admin checks it before you can use MIZAN.';

  @override
  String get signupNip => 'NIP';

  @override
  String get signupNipHelp => 'As on your employee card, with or without dots';

  @override
  String get signupFullName => 'Full name';

  @override
  String get signupJobTitle => 'Job title (optional)';

  @override
  String get signupJobTitleHelp =>
      'Only needed if you are not in the employee data';

  @override
  String get signupSalesCode => 'Sales code (optional)';

  @override
  String get signupSalesCodeHelp =>
      'If you have one: used for Race, RM Workstation and your customers.';

  @override
  String get signupSend => 'Send for approval';

  @override
  String get lockUpdateTitle => 'Update required';

  @override
  String get lockMaintenanceTitle => 'Under maintenance';

  @override
  String get lockUpdateMessage =>
      'A newer version of MIZAN is needed to continue.';

  @override
  String get lockMaintenanceMessage =>
      'We\'re improving MIZAN. Please try again later.';

  @override
  String get lockMaintenanceHeadline => 'Back\nsoon.';

  @override
  String get lockUpdateHeadline => 'Time to\nupdate.';

  @override
  String get lockBackAroundLabel => 'BACK AROUND';

  @override
  String get lockYourVersion => 'YOUR VERSION';

  @override
  String get lockNeededVersion => 'NEEDED';

  @override
  String lockNeededValue(String version) {
    return '$version or newer';
  }

  @override
  String get lockOlderVersion => 'an older version';

  @override
  String get lockUpdateNow => 'Update now';

  @override
  String get lockAlreadyUpdated => 'I already updated';

  @override
  String updateOfferTitle(String version) {
    return 'MIZAN $version is available';
  }

  @override
  String get updateOfferMessage => 'Update for the newest features and fixes.';

  @override
  String get updateOfferButton => 'Update';

  @override
  String get commonOpen => 'Open';

  @override
  String get commonSave => 'Save';

  @override
  String get commonNoData => 'No data';

  @override
  String commonRankOf(String total) {
    return 'of $total';
  }

  @override
  String get homeGoodMorning => 'Good morning';

  @override
  String get homeGoodAfternoon => 'Good afternoon';

  @override
  String get homeGoodEvening => 'Good evening';

  @override
  String get homeGoodNight => 'Good night';

  @override
  String homeGreetingName(String greeting, String name) {
    return '$greeting, $name';
  }

  @override
  String get homeNotifications => 'Notifications';

  @override
  String homeNotificationsUnread(int count) {
    return 'Notifications, $count unread';
  }

  @override
  String get homeRaceToday => 'Your race today';

  @override
  String get homeHelp => 'Help';

  @override
  String get homeMaintenance => 'Dashboard maintenance';

  @override
  String get homeDashboards => 'Dashboards';

  @override
  String get homeSeeAll => 'See all';

  @override
  String get homeRaceNotLoaded => 'Couldn\'t load the race.';

  @override
  String get homeNotRanked => 'You\'re not in this ranking yet.';

  @override
  String homeLeading(String name) {
    return 'Leading: $name';
  }

  @override
  String get homeYouLead => 'You\'re leading. Keep it up!';

  @override
  String get homeNeedHelp => 'Need help?';

  @override
  String get homeNeedHelpBody => 'Find answers, or reach a Call Center.';

  @override
  String homeNewReplies(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count new replies',
      one: '1 new reply',
    );
    return '$_temp0';
  }

  @override
  String get homeDashboardsLive => 'All your dashboards are live';

  @override
  String homeDashboardsWaiting(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count dashboards wait for your check',
      one: '1 dashboard waits for your check',
    );
    return '$_temp0';
  }

  @override
  String homeNextTakedown(String time) {
    return 'Next takedown $time';
  }

  @override
  String get homeHiddenUntilFinish => 'Hidden from users until you tap Finish';

  @override
  String get profileHelp => 'Help';

  @override
  String get profileReligion => 'Religion';

  @override
  String get profileNotSet => 'Not set';

  @override
  String get profileAdzan => 'Adzan';

  @override
  String get profileAdzanBody =>
      'Play the call to prayer at the five daily prayers';

  @override
  String get profilePhotoUpdated => 'Photo updated.';

  @override
  String get profilePhotoFailed =>
      'Couldn\'t update your photo. Please try again.';

  @override
  String get profileTooManyChanges => 'Too many changes. Try again later.';

  @override
  String get profileOffline => 'Can\'t reach the server.';

  @override
  String get profileSignOutTitle => 'Sign out?';

  @override
  String get profileSignOutBody =>
      'You will need to sign in again to use MIZAN.';

  @override
  String get profileViewPhoto => 'View photo';

  @override
  String get profileAddPhoto => 'Add photo';

  @override
  String get profileChangePhoto => 'Change photo';

  @override
  String get profilePhotoTitle => 'Profile photo';

  @override
  String get profilePhotoNotLoaded => 'Can\'t load the photo.';

  @override
  String profileAsOfMonth(String month, int year) {
    return 'As of $month $year';
  }

  @override
  String profileAsOfDate(String date) {
    return 'As of $date';
  }

  @override
  String get profilePortfolioNotLoaded => 'Couldn\'t load your portfolio.';

  @override
  String profileAcquiredThrough(int year, String month) {
    return 'Acquired in $year through $month';
  }

  @override
  String profileBalanceAtEnd(String month) {
    return 'Balance at the end of $month';
  }

  @override
  String profileNothingAcquired(String month) {
    return 'Nothing acquired in $month';
  }

  @override
  String profileAcquiredIn(String amount, String month) {
    return '+$amount in $month';
  }

  @override
  String profileSameAs(String month) {
    return 'Same as $month';
  }

  @override
  String profileVersus(String change, String month) {
    return '$change vs $month';
  }

  @override
  String profileRankIn(String role) {
    return 'Rank in $role';
  }

  @override
  String get profileRankOverall => 'Rank overall';

  @override
  String profileRunningTotal(int year) {
    return 'Running total since January $year, as in the season race. Tap a month for its value.';
  }

  @override
  String get profileMonthEnd =>
      'Month-end balance, last 12 months. Tap a month for its value.';

  @override
  String get profileBestMonth => 'Best month';

  @override
  String get profileHighest => 'Highest Performance';

  @override
  String get profileNoPortfolio => 'No portfolio yet';

  @override
  String get profileNoPortfolioYet =>
      'Your numbers show up here once the race data includes your sales code.';

  @override
  String get profileNoSalesCode =>
      'Ask your admin to add your sales code to see your portfolio.';

  @override
  String get profileEmail => 'Email';

  @override
  String get profileSalesCode => 'Sales code';

  @override
  String get profileJobTitle => 'Job title';

  @override
  String get profileDivision => 'Division';

  @override
  String get profileBranch => 'Branch';

  @override
  String get profileArea => 'Area';

  @override
  String profileTotalOf(String category) {
    return 'Total $category';
  }

  @override
  String profileChartLabel(int count, String summary) {
    return 'Chart of the last $count months. $summary.';
  }

  @override
  String profileChartRange(String from, String to) {
    return 'From $from to $to';
  }

  @override
  String get workstationTotal => 'Total';

  @override
  String get workstationTapToWiden => 'Tap a column with » to see it in full.';

  @override
  String get workstationSwipe =>
      'Swipe the table to see every column; tap « to narrow a column.';

  @override
  String get scrollMoreLeft => 'More to the left';

  @override
  String get scrollMoreRight => 'More to the right';

  @override
  String missedMore(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count more notifications',
      one: '1 more notification',
    );
    return '$_temp0';
  }

  @override
  String get religionTitle => 'Your religion';

  @override
  String get religionBody =>
      'MIZAN uses this for features like the adzan at prayer times.';

  @override
  String get religionNotSaved => 'Couldn\'t save. Please try again.';

  @override
  String get religionNotLoaded =>
      'Couldn\'t load the list. Check your connection and try again.';

  @override
  String get dashOther => 'Other';

  @override
  String get dashReasonDataWrong => 'Data looks wrong';

  @override
  String get dashReasonNotLoading => 'Doesn\'t load';

  @override
  String get dashReasonFilter => 'Filter not right for me';

  @override
  String get dashReasonOther => 'Something else';

  @override
  String get dashBubbleStart => 'Let\'s check your reports!';

  @override
  String get dashBubbleKeepGoing => 'Keep going!';

  @override
  String get dashBubbleNice => 'Nice work!';

  @override
  String get dashEveryCategory => 'That\'s every category';

  @override
  String get dashLastOpened => 'Last opened';

  @override
  String dashSearchNoMatch(String query) {
    return 'No dashboards match \"$query\".';
  }

  @override
  String get dashDidYouMean => 'Did you mean ';

  @override
  String dashAllIn(String category) {
    return 'All in $category';
  }

  @override
  String dashSeeAllResults(int count, String query) {
    return 'See all $count results for \"$query\"';
  }

  @override
  String get dashRecentlyViewed => 'Recently viewed';

  @override
  String get dashCategories => 'Categories';

  @override
  String get dashSearchHint =>
      'Type a dashboard name, a category or a word from its description.';

  @override
  String get dashSearch => 'Search dashboards';

  @override
  String get dashReportNotOpened => 'Couldn\'t open the report.';

  @override
  String get dashFilterFailed => 'Couldn\'t apply the filter.';

  @override
  String get dashReportSent => 'Thanks. Your report was sent to the admin.';

  @override
  String get dashReportProblem => 'Report a problem';

  @override
  String get dashFilterAll => 'All';

  @override
  String dashFilterSearch(String filter) {
    return 'Search $filter';
  }

  @override
  String get dashHiddenUntilFinished =>
      'Hidden from users until it is finished.';

  @override
  String get dashHiddenCheckFinish =>
      'Hidden from users. Check it, then tap Finish.';

  @override
  String get dashBeingUpdated =>
      'This dashboard is being updated. The numbers may change soon.';

  @override
  String get dashUpdated => 'This dashboard was updated.';

  @override
  String get dashReload => 'Reload';

  @override
  String get maintFinish => 'Finish';

  @override
  String get dashReportTooMany =>
      'You\'ve sent several reports already. Try again later.';

  @override
  String get dashReportFailed =>
      'Couldn\'t send the report. Check your connection and try again.';

  @override
  String get dashReportWhat => 'What did you see? (optional)';

  @override
  String get dashAddScreenshot => 'Add screenshot';

  @override
  String get dashSending => 'Sending…';

  @override
  String get dashSendReport => 'Send report';

  @override
  String get dashScreenshot => 'Screenshot';

  @override
  String get dashScreenshotAttached => 'Screenshot attached';

  @override
  String get dashRemoveScreenshot => 'Remove screenshot';

  @override
  String get dashNotLoaded => 'Couldn\'t load the dashboards.';

  @override
  String dashNoResults(String query) {
    return 'No results for \"$query\"';
  }

  @override
  String dashResults(int count, String query) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count results for \"$query\"',
      one: '1 result for \"$query\"',
    );
    return '$_temp0';
  }

  @override
  String get dashClear => 'Clear';

  @override
  String dashTryHint(String hint) {
    return 'Try \"$hint\", or another word from the title.';
  }

  @override
  String get dashTryAnother => 'Try another word from the title or category.';

  @override
  String get dashShowAll => 'Show all';

  @override
  String get dashLoading => 'Loading dashboards';

  @override
  String get dashCategoriesHint => 'Tap one to see its reports';

  @override
  String get dashMoreCategories => 'More categories';

  @override
  String dashContinueTitle(String title) {
    return 'Continue where you left off: $title';
  }

  @override
  String get dashContinue => 'Continue where you left off';

  @override
  String get dashEmpty => 'No dashboards yet';

  @override
  String get dashEmptyBody =>
      'Reports your admin shares with you will show up here.';

  @override
  String get dashUnavailable => 'Sorry, this dashboard isn\'t available yet';

  @override
  String get dashUnavailableBody =>
      'It\'s being checked before it opens today. Please come back a little later.';

  @override
  String get dashPreparing => 'Preparing';

  @override
  String get dashBeingPrepared => 'Being prepared';

  @override
  String get dashCategoryEmpty => 'No reports in this category anymore.';

  @override
  String get maintNotSaved => 'Couldn\'t save. Check your connection.';

  @override
  String maintIsLive(String title) {
    return '\"$title\" is live for users.';
  }

  @override
  String maintFinishAllTitle(int count) {
    return 'Finish all $count dashboards?';
  }

  @override
  String get maintFinishAllBody =>
      'Users will see them again right away. Only do this after you have checked each one.';

  @override
  String get maintFinishAll => 'Finish all';

  @override
  String get maintAllLive => 'All your dashboards are live for users.';

  @override
  String maintIsHidden(String title) {
    return '\"$title\" is hidden until you tap Finish.';
  }

  @override
  String get maintNoneAssigned => 'No dashboards are assigned to you.';

  @override
  String maintFinishAllCount(int count) {
    return 'Finish all ($count)';
  }

  @override
  String get maintDailyTakedown => 'Taken down every day at 06:00 WIB.';

  @override
  String maintNextTakedown(String time) {
    return 'Next takedown $time.';
  }

  @override
  String get maintHidden => 'Hidden from users';

  @override
  String maintHiddenSince(String time) {
    return 'Hidden from users since $time';
  }

  @override
  String get maintLive => 'Live for users';

  @override
  String get maintCheck => 'Check';

  @override
  String get maintTakeDown => 'Take down';

  @override
  String maintTakeDownTitle(String title) {
    return 'Take down \"$title\"?';
  }

  @override
  String get maintTakeDownBody =>
      'Users will see \"not available yet\" until every maintainer taps Finish.';

  @override
  String get maintReason => 'Reason (optional)';

  @override
  String get maintReasonHint => 'e.g. Data not updated yet';

  @override
  String homeWaitingOthers(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count dashboards wait for other maintainers',
      one: '1 dashboard waits for another maintainer',
    );
    return '$_temp0';
  }

  @override
  String get homeWaitingOthersHint =>
      'You checked yours. They come back once the others tap Finish.';

  @override
  String get maintReports => 'Reports';

  @override
  String maintReportFrom(String name, String time) {
    return 'From $name · $time';
  }

  @override
  String get maintReportWaiting =>
      'Taken down. This report closes once the dashboard is back for users.';

  @override
  String maintReportClosed(String name) {
    return 'Report closed. $name has been told.';
  }

  @override
  String get chatBoxOpen => 'Open';

  @override
  String chatAnsweringAs(String name) {
    return 'Employees see you as $name.';
  }

  @override
  String get homeChatsAnswered => 'No unread chats';

  @override
  String homeChatsUnread(int count) {
    return '$count chats waiting for your reply';
  }

  @override
  String homeChatsOpen(int count) {
    return '$count open';
  }

  @override
  String get homeNoReports => 'No open reports';

  @override
  String get homeReportsHelpdesk =>
      'As the helpdesk you get every dashboard report.';

  @override
  String get maintFollowUp => 'Follow up';

  @override
  String maintFollowUpTitle(String name) {
    return 'Follow up for $name';
  }

  @override
  String get maintFollowUpHint => 'What has been done or happens next';

  @override
  String get maintFollowUpSend => 'Send';

  @override
  String maintFollowUpSent(String name) {
    return 'Sent. $name has been told.';
  }

  @override
  String get maintFinishReport => 'Finish';

  @override
  String get maintFinishReportTitle => 'Finish this report?';

  @override
  String maintFinishReportBody(String name) {
    return '$name will hear the report is done.';
  }

  @override
  String get maintFinishNote => 'Message for the reporter (optional)';

  @override
  String get maintReplyYou => 'You';

  @override
  String get maintCantOpen => 'You can\'t open this dashboard.';

  @override
  String maintReportTakenDown(String title) {
    return '\"$title\" is hidden. The report closes once it\'s back.';
  }

  @override
  String maintCheckedWaiting(String title, String names) {
    return 'Checked. \"$title\" comes back once $names also tap Finish.';
  }

  @override
  String maintYouChecked(String names) {
    return 'You checked · waiting for $names';
  }

  @override
  String get maintAllChecked =>
      'Checked. Dashboards you share come back once their other maintainers tap Finish.';

  @override
  String get maintReportPhoto => 'Screenshot from the reporter';

  @override
  String homeReportsNew(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count new reports',
      one: '1 new report',
    );
    return '$_temp0';
  }

  @override
  String get linkOpenTitle => 'Open this link?';

  @override
  String get linkOpenBody => 'This opens outside MIZAN.';

  @override
  String get linkNotOpened => 'Couldn\'t open the link.';

  @override
  String get channelGeneral => 'Campaigns, race updates and other news';

  @override
  String get channelChat => 'New chat messages';

  @override
  String get channelAdzan => 'The call to prayer at each prayer time';

  @override
  String get animationUnavailable => 'Animation unavailable';

  @override
  String get listNotLoaded => 'Couldn\'t load the list.';

  @override
  String get listNoMatches => 'No matches.';

  @override
  String get photoTake => 'Take photo';

  @override
  String get photoGallery => 'Choose from gallery';

  @override
  String get photoCameraDenied =>
      'Can\'t open the camera. Check the camera permission.';

  @override
  String get photoLibraryDenied =>
      'Can\'t open your photos. Check the photo permission.';

  @override
  String get photoWrongType => 'Only JPEG, PNG or WebP photos can be sent.';

  @override
  String get photoTooLarge => 'This photo is too large.';

  @override
  String get photoUnusable => 'Couldn\'t use this photo. Try another one.';

  @override
  String get photoAdjust => 'Adjust photo';

  @override
  String get photoAdjustHint => 'Drag to move, pinch to zoom';

  @override
  String get photoUse => 'Use photo';

  @override
  String get photoNotOpened => 'Can\'t open this photo.';

  @override
  String get lockStoreNotOpened => 'Couldn\'t open the store.';

  @override
  String get commonLoading => 'Loading…';

  @override
  String get chatStatusWaiting => 'Waiting';

  @override
  String get chatStatusActive => 'In progress';

  @override
  String get chatStatusClosed => 'Closed';

  @override
  String get chatSystem => 'System';

  @override
  String chatLogOpened(String who) {
    return '$who started the chat';
  }

  @override
  String chatLogClaimed(String who) {
    return '$who took the chat';
  }

  @override
  String chatLogTransferRequested(String who, String agent) {
    return '$who offered a transfer to $agent';
  }

  @override
  String chatLogTransferAccepted(String who, String agent) {
    return '$who accepted the transfer from $agent';
  }

  @override
  String chatLogTransferDeclined(String who) {
    return '$who declined the transfer';
  }

  @override
  String chatLogTransferExpired(String agent) {
    return 'Transfer to $agent was not answered';
  }

  @override
  String chatLogTransferCancelled(String agent) {
    return 'Transfer to $agent was cancelled';
  }

  @override
  String chatLogReleased(String who) {
    return '$who put it back in the queue';
  }

  @override
  String chatLogClosed(String who) {
    return '$who closed the chat';
  }

  @override
  String chatLogReopened(String who) {
    return '$who reopened the chat';
  }

  @override
  String chatLogReassigned(String who, String agent) {
    return '$who assigned the chat to $agent';
  }

  @override
  String get chatBoxClosed => 'Closed';

  @override
  String chatError(String status) {
    return 'Something went wrong ($status).';
  }

  @override
  String get chatHistory => 'Handling history';

  @override
  String get chatNoHistory => 'No history yet.';

  @override
  String get chatConnecting => 'Connecting…';

  @override
  String get chatNoneMine => 'You\'re not handling any chats.';

  @override
  String get chatNoneClosed => 'No closed chats yet.';

  @override
  String get chatDoneTitle => 'Mark as done?';

  @override
  String get chatCloseTitle => 'Close this chat?';

  @override
  String get chatDoneBody =>
      'If you still have a question, send another message to reopen it.';

  @override
  String get chatCloseBody =>
      'The requester can reopen it by sending a message.';

  @override
  String get chatMarkDone => 'Mark as done';

  @override
  String get chatClose => 'Close';

  @override
  String get chatClosed => 'Chat closed.';

  @override
  String get chatSendAgain => 'Send again';

  @override
  String get chatDelete => 'Delete message';

  @override
  String get chatTitle => 'Chat';

  @override
  String get chatFirstMessage => 'Your first message goes to the queue';

  @override
  String get chatCloseMenu => 'Close chat';

  @override
  String chatFromHelpBot(String question) {
    return 'From the help bot: $question. The answer didn\'t help them.';
  }

  @override
  String get chatIsClosed => 'This chat is closed.';

  @override
  String chatAfterHelp(String question) {
    return 'You read \"$question\". Tell us what is still wrong and an agent will reply here.';
  }

  @override
  String get chatWriteQuestion =>
      'Write your question. An agent will reply here.';

  @override
  String get chatToday => 'Today';

  @override
  String get chatYesterday => 'Yesterday';

  @override
  String get chatSendPhoto => 'Send photo';

  @override
  String get chatCaption => 'Add a caption…';

  @override
  String get chatSend => 'Send';

  @override
  String chatYou(String text) {
    return 'You: $text';
  }

  @override
  String get chatInternalNote => 'Internal note';

  @override
  String chatInternalNoteBy(String name) {
    return 'Internal note · $name';
  }

  @override
  String get chatNotSent => 'Not sent. Tap for options.';

  @override
  String chatNotSentBecause(String reason) {
    return 'Not sent: $reason';
  }

  @override
  String get chatPhoto => 'Photo';

  @override
  String get chatLoadAgain => 'Load again';

  @override
  String get chatPhotoNotLoaded => 'Can\'t load this photo.';

  @override
  String get chatTickSending => 'Sending';

  @override
  String get chatTickFailed => 'Failed';

  @override
  String get chatTickRead => 'Read';

  @override
  String get chatTickDelivered => 'Delivered';

  @override
  String get chatTickSent => 'Sent';

  @override
  String get chatSendAPhoto => 'Send a photo';

  @override
  String get chatWriteNote => 'Write an internal note…';

  @override
  String get chatWriteMessage => 'Write a message…';

  @override
  String get chatSaveNote => 'Save note';

  @override
  String get chatReply => 'Reply';

  @override
  String get helpMainMenu => 'Main menu';

  @override
  String get helpYesThanks => 'Yes, thanks';

  @override
  String get helpNo => 'No';

  @override
  String get helpAnotherQuestion => 'Another question';

  @override
  String get helpTheCallCenter => 'the Call Center';

  @override
  String get helpSearch => 'Search';

  @override
  String get helpTypeQuestion => 'Type your question…';

  @override
  String get helpBackToAnswers => 'Back to the answers';

  @override
  String helpWriteTo(String desk) {
    return 'Write to $desk';
  }

  @override
  String get helpDone => 'Done';

  @override
  String get helpOtherTopic => 'Pick another topic';

  @override
  String helpEscalate(String desk) {
    return 'Sorry that didn\'t help. I\'ll connect you to $desk. Tell them what\'s still wrong and an agent will reply.';
  }

  @override
  String get helpGlad => 'Glad I could help. Anything else?';

  @override
  String get helpDidItAnswer => 'Did this answer your question?';

  @override
  String get helpMightBe => 'This might be what you need:';

  @override
  String get helpAnswersAgain => 'Here are those answers again:';

  @override
  String get helpNotFound =>
      'I couldn\'t find that. Try other words, or look through a topic.';

  @override
  String helpCommonQuestions(String topic) {
    return 'Common questions about $topic:';
  }

  @override
  String helpGreeting(String name) {
    return 'Hi $name! What do you need help with? Pick a topic or type your question below.';
  }

  @override
  String helpNoTopics(String name) {
    return 'Hi $name! There are no help topics for you yet.';
  }

  @override
  String get helpWhatElse => 'What else can I help with?';

  @override
  String get helpThere => 'there';

  @override
  String get helpNotLoaded => 'Couldn\'t load help.';

  @override
  String get helpYourChats => 'Your chats';

  @override
  String get helpIntro =>
      'Answers to common questions. A call center takes over when they don\'t help.';

  @override
  String get helpStartOver => 'Start over';

  @override
  String get helpBotName => 'MIZAN Assistant';

  @override
  String get helpTyping => 'Typing';

  @override
  String get raceScopeMyRole => 'My Role';

  @override
  String get raceScopeTopPerson => 'Top Person';

  @override
  String get raceMetricPosition => 'Position';

  @override
  String get raceMetricAcquisition => 'Acquisition';

  @override
  String get raceMetricAverageBalance => 'Average Balance';

  @override
  String get raceMetricReward => 'Reward';

  @override
  String get raceYouToday => 'Your position today';

  @override
  String get raceYouTodayAll => 'Your position today (all roles)';

  @override
  String get raceYouSeason => 'Your season position';

  @override
  String get raceYouSeasonAll => 'Your season position (all roles)';

  @override
  String get raceToday => 'Today';

  @override
  String get raceTopChampions => 'Top Champions';

  @override
  String raceUpdated(String date, String time) {
    return '$date · updated $time';
  }

  @override
  String get raceNotRanked => 'Not ranked yet';

  @override
  String raceRankOf(int rank, String total) {
    return '#$rank of $total';
  }

  @override
  String get raceYou => 'You';

  @override
  String raceLeadsBy(String name, String amount) {
    return '$name leads by $amount';
  }

  @override
  String raceMonthlyTrend(String metric) {
    return 'Monthly $metric Trend';
  }

  @override
  String raceTop3AndYou(String unit) {
    return 'Top 3 + you · $unit';
  }

  @override
  String get raceUnitTrillion => 'in trillion Rupiah';

  @override
  String get raceUnitBillion => 'in billion Rupiah';

  @override
  String get raceUnitMillion => 'in million Rupiah';

  @override
  String get raceUnitThousand => 'in thousand Rupiah';

  @override
  String get raceUnitRupiah => 'in Rupiah';

  @override
  String get raceNotLoaded => 'Couldn\'t load the race data.';

  @override
  String racePlaceNotOpened(String name) {
    return 'Couldn\'t open $name\'s place.';
  }

  @override
  String get raceSeeRanking => 'See the ranking';

  @override
  String get raceBackToTop => 'Back to top';

  @override
  String get raceNoData =>
      'No race data yet.\nUpload the reports on the admin Race Data page.';

  @override
  String get racePodium => 'Today\'s Podium';

  @override
  String raceSeason(int year) {
    return 'Season $year';
  }

  @override
  String racePeople(String scope, int count) {
    return '$scope · $count people';
  }

  @override
  String get raceRankBy => 'Rank by';

  @override
  String get raceFindSales => 'Find sales';

  @override
  String get raceIntroLabel => 'Top Champions intro. Tap to skip.';

  @override
  String get raceTapToSkip => 'Tap to skip';

  @override
  String get raceSearchHint => 'Name or sales code';

  @override
  String get raceSearchFailed => 'Couldn\'t search right now.';

  @override
  String get raceSearchPrompt => 'Type a name or sales code.';

  @override
  String get raceSearchNone => 'Nobody found in this ranking.';

  @override
  String raceYouName(String name) {
    return 'You ($name)';
  }

  @override
  String get prayerImsak => 'Imsak';

  @override
  String get prayerFajr => 'Fajr';

  @override
  String get prayerSunrise => 'Sunrise';

  @override
  String get prayerDhuha => 'Dhuha';

  @override
  String get prayerDhuhr => 'Dhuhr';

  @override
  String get prayerAsr => 'Asr';

  @override
  String get prayerMaghrib => 'Maghrib';

  @override
  String get prayerIsha => 'Isha';

  @override
  String prayerItsTime(String prayer, String city) {
    return 'It\'s time for $prayer · $city';
  }

  @override
  String get prayerTimesLabel => 'PRAYER TIMES';

  @override
  String get prayerNextLabel => 'NEXT PRAYER';

  @override
  String get prayerNow => 'now';

  @override
  String prayerInHours(int h, int m) {
    return 'in ${h}h ${m}m';
  }

  @override
  String prayerInMinutes(int m) {
    return 'in ${m}m';
  }

  @override
  String prayerInSeconds(int m, String s) {
    return 'in ${m}m ${s}s';
  }

  @override
  String get prayerFindingLocation => 'Finding your location…';

  @override
  String get prayerTapChooseCity => 'Tap to choose your city';

  @override
  String get prayerLoading => 'Loading prayer times…';

  @override
  String get prayerNotLoaded => 'Couldn\'t load times. Tap to retry.';

  @override
  String get prayerChooseYourCity => 'Choose your city';

  @override
  String get prayerSearchCity => 'Search city or regency';

  @override
  String get prayerChooseCity => 'Choose city';

  @override
  String prayerSemantics(String location, String next, String countdown) {
    return 'Prayer times, $location. $next, $countdown. Tap to change city.';
  }

  @override
  String get prayerYourLocation => 'Your location';

  @override
  String get prayerSourceTitle => 'Where the times come from';

  @override
  String get prayerSourceKemenag => 'Official Kemenag RI times';

  @override
  String prayerSourceKemenagBody(String city) {
    return 'For $city, from the Kemenag list of cities (via myquran.com). The city follows your location and changes when you move more than 30 km.';
  }

  @override
  String prayerSourceManualBody(String city) {
    return 'For $city, the city you picked. When you move more than 30 km away, the times follow your location again.';
  }

  @override
  String get prayerSourceCalculated => 'Calculated from your location';

  @override
  String prayerSourceCalculatedBody(String place) {
    return '$place didn\'t match a city in the Kemenag list, so the times are calculated from your GPS coordinates with Kemenag\'s criteria (Fajr at 20°, Isha at 18°). They can be about a minute off the official times.';
  }

  @override
  String get prayerChangeCity => 'Change city';

  @override
  String get prayerChooseKemenagCity => 'Pick a Kemenag city';

  @override
  String get prayerFollowLocation => 'Follow my location';

  @override
  String get prayerLocationUnavailable =>
      'Location unavailable. Turn on location and allow MIZAN to use it.';

  @override
  String get inboxNotLoaded => 'Couldn\'t load your notifications.';

  @override
  String get inboxMarkAllRead => 'Mark all read';

  @override
  String get inboxEmpty =>
      'No notifications yet.\nReminders and news from your admin show up here.';

  @override
  String get loginRamadan => 'Ramadan\nMubarak.';

  @override
  String get loginRamadanMessage => 'Wishing you a blessed fast.';

  @override
  String get loginNyepi => 'Happy\nNyepi.';

  @override
  String loginNyepiMessage(int year) {
    return 'Saka New Year $year. Peace for all.';
  }

  @override
  String get loginImlek => 'Gong Xi\nFa Cai.';

  @override
  String get loginImlekMessage => 'Wishing you a more successful year.';

  @override
  String get loginImlekLabel => 'LUNAR NEW YEAR';

  @override
  String loginChineseYear(String animal, String element) {
    return '$element $animal';
  }

  @override
  String get zodiacRat => 'Rat';

  @override
  String get zodiacOx => 'Ox';

  @override
  String get zodiacTiger => 'Tiger';

  @override
  String get zodiacRabbit => 'Rabbit';

  @override
  String get zodiacDragon => 'Dragon';

  @override
  String get zodiacSnake => 'Snake';

  @override
  String get zodiacHorse => 'Horse';

  @override
  String get zodiacGoat => 'Goat';

  @override
  String get zodiacMonkey => 'Monkey';

  @override
  String get zodiacRooster => 'Rooster';

  @override
  String get zodiacDog => 'Dog';

  @override
  String get zodiacPig => 'Pig';

  @override
  String get elementWood => 'Wood';

  @override
  String get elementFire => 'Fire';

  @override
  String get elementEarth => 'Earth';

  @override
  String get elementMetal => 'Metal';

  @override
  String get elementWater => 'Water';

  @override
  String get rupiahThousand => 'K';

  @override
  String get rupiahMillion => 'M';

  @override
  String get rupiahBillion => 'B';

  @override
  String get rupiahTrillion => 'T';

  @override
  String get decimalSeparator => '.';

  @override
  String get profileTutorial => 'Tutorial';

  @override
  String get profileArrangeHome => 'Arrange Home';

  @override
  String get homePartsHint =>
      'Drag to change the order. Switch off what you don\'t need.';

  @override
  String get homePartsPrayer => 'Prayer times';

  @override
  String get homePartsCampaigns => 'Campaign banners';

  @override
  String get homePartsReset => 'Reset';

  @override
  String get homePartsSaveFailed => 'Couldn\'t save. Please try again.';

  @override
  String homePartsDrag(String part) {
    return 'Drag to move $part';
  }

  @override
  String get tutorialSkip => 'Skip';

  @override
  String get tutorialNext => 'Next';

  @override
  String get tutorialDone => 'Got it';

  @override
  String tutorialStep(int step, int total) {
    return '$step of $total';
  }

  @override
  String get tutorialPrayerTitle => 'Prayer times';

  @override
  String get tutorialPrayerBody =>
      'Counts down to the next prayer in your city. Tap the card to change the city.';

  @override
  String get tutorialPrayerAdzan =>
      'The adzan plays at each of the five prayers, even with the app closed. Turn it off any time in My Profile.';

  @override
  String get tutorialRaceTitle => 'Your race today';

  @override
  String get tutorialRaceBody =>
      'Your rank and Rupiah volume in your role today, and who is leading. Tap to open the full Race.';

  @override
  String get tutorialHelpTitle => 'Need help?';

  @override
  String get tutorialHelpBody =>
      'Ask the MIZAN assistant anything, or go on to the Call Center. You can see this tutorial again in My Profile.';

  @override
  String get privacyTitle => 'Privacy Policy';

  @override
  String privacyUpdated(String date) {
    return 'Last updated $date';
  }

  @override
  String get privacyNotLoaded => 'Couldn\'t load the privacy policy.';

  @override
  String get tutorialChooseBody =>
      'Start from the beginning, or pick one feature.';

  @override
  String get tutorialFromStart => 'From the start';

  @override
  String get tutorialFromStartBody => 'Home, Race, then My Profile';

  @override
  String get tutorialHomeBody => 'Prayer times, your race today and help';

  @override
  String get tutorialRaceSectionBody => 'Rankings, the podium and search';

  @override
  String get tutorialProfileSectionBody =>
      'Your photo, RM Workstation and settings';

  @override
  String get tutorialRaceControlsTitle => 'Set up your Race';

  @override
  String get tutorialRaceControlsBody =>
      'Pick who to compare, switch between Today and Season, and change the order with Rank by.';

  @override
  String get tutorialRacePodiumTitle => 'Top 3 Podium';

  @override
  String get tutorialRacePodiumBody =>
      'Today\'s top three with their Rupiah volume. Under Season, this becomes the trend for each month.';

  @override
  String get tutorialRaceSearchTitle => 'Find anyone';

  @override
  String get tutorialRaceSearchBody =>
      'Tap to search for a name and jump straight to their row in the ranking.';

  @override
  String get tutorialProfileCardTitle => 'Your profile';

  @override
  String get tutorialProfileCardBody =>
      'Tap your photo to see it, or the camera to change it.';

  @override
  String get tutorialWorkstationTitle => 'RM Workstation';

  @override
  String get tutorialWorkstationBody =>
      'Your month-end balance and rank over the last 12 months. Tap a month on the chart to see its value.';

  @override
  String get tutorialSettingsTitle => 'Settings';

  @override
  String get tutorialSettingsBody =>
      'Change your religion, language and adzan. Help, Tutorial and Privacy Policy are here too.';
}
