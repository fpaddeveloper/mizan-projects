import 'dart:async';

import 'package:flutter/foundation.dart';
import 'package:flutter/widgets.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:intl/intl.dart' as intl;

import 'app_localizations_en.dart';
import 'app_localizations_id.dart';

// ignore_for_file: type=lint

/// Callers can lookup localized strings with an instance of AppLocalizations
/// returned by `AppLocalizations.of(context)`.
///
/// Applications need to include `AppLocalizations.delegate()` in their app's
/// `localizationDelegates` list, and the locales they support in the app's
/// `supportedLocales` list. For example:
///
/// ```dart
/// import 'generated/app_localizations.dart';
///
/// return MaterialApp(
///   localizationsDelegates: AppLocalizations.localizationsDelegates,
///   supportedLocales: AppLocalizations.supportedLocales,
///   home: MyApplicationHome(),
/// );
/// ```
///
/// ## Update pubspec.yaml
///
/// Please make sure to update your pubspec.yaml to include the following
/// packages:
///
/// ```yaml
/// dependencies:
///   # Internationalization support.
///   flutter_localizations:
///     sdk: flutter
///   intl: any # Use the pinned version from flutter_localizations
///
///   # Rest of dependencies
/// ```
///
/// ## iOS Applications
///
/// iOS applications define key application metadata, including supported
/// locales, in an Info.plist file that is built into the application bundle.
/// To configure the locales supported by your app, you’ll need to edit this
/// file.
///
/// First, open your project’s ios/Runner.xcworkspace Xcode workspace file.
/// Then, in the Project Navigator, open the Info.plist file under the Runner
/// project’s Runner folder.
///
/// Next, select the Information Property List item, select Add Item from the
/// Editor menu, then select Localizations from the pop-up menu.
///
/// Select and expand the newly-created Localizations item then, for each
/// locale your application supports, add a new item and select the locale
/// you wish to add from the pop-up menu in the Value field. This list should
/// be consistent with the languages listed in the AppLocalizations.supportedLocales
/// property.
abstract class AppLocalizations {
  AppLocalizations(String locale)
    : localeName = intl.Intl.canonicalizedLocale(locale.toString());

  final String localeName;

  static AppLocalizations? of(BuildContext context) {
    return Localizations.of<AppLocalizations>(context, AppLocalizations);
  }

  static const LocalizationsDelegate<AppLocalizations> delegate =
      _AppLocalizationsDelegate();

  /// A list of this localizations delegate along with the default localizations
  /// delegates.
  ///
  /// Returns a list of localizations delegates containing this delegate along with
  /// GlobalMaterialLocalizations.delegate, GlobalCupertinoLocalizations.delegate,
  /// and GlobalWidgetsLocalizations.delegate.
  ///
  /// Additional delegates can be added by appending to this list in
  /// MaterialApp. This list does not have to be used at all if a custom list
  /// of delegates is preferred or required.
  static const List<LocalizationsDelegate<dynamic>> localizationsDelegates =
      <LocalizationsDelegate<dynamic>>[
        delegate,
        GlobalMaterialLocalizations.delegate,
        GlobalCupertinoLocalizations.delegate,
        GlobalWidgetsLocalizations.delegate,
      ];

  /// A list of this localizations delegate's supported locales.
  static const List<Locale> supportedLocales = <Locale>[
    Locale('en'),
    Locale('id'),
  ];

  /// This language's own name, shown in the language picker.
  ///
  /// In en, this message translates to:
  /// **'English'**
  String get languageName;

  /// No description provided for @languageTitle.
  ///
  /// In en, this message translates to:
  /// **'Language'**
  String get languageTitle;

  /// No description provided for @languageFollowDevice.
  ///
  /// In en, this message translates to:
  /// **'Same as phone'**
  String get languageFollowDevice;

  /// No description provided for @commonCancel.
  ///
  /// In en, this message translates to:
  /// **'Cancel'**
  String get commonCancel;

  /// No description provided for @commonTryAgain.
  ///
  /// In en, this message translates to:
  /// **'Try again'**
  String get commonTryAgain;

  /// No description provided for @commonNotNow.
  ///
  /// In en, this message translates to:
  /// **'Not now'**
  String get commonNotNow;

  /// No description provided for @commonLater.
  ///
  /// In en, this message translates to:
  /// **'Later'**
  String get commonLater;

  /// No description provided for @commonSignOut.
  ///
  /// In en, this message translates to:
  /// **'Sign out'**
  String get commonSignOut;

  /// No description provided for @navHome.
  ///
  /// In en, this message translates to:
  /// **'Home'**
  String get navHome;

  /// No description provided for @navDashboard.
  ///
  /// In en, this message translates to:
  /// **'Dashboard'**
  String get navDashboard;

  /// No description provided for @navRace.
  ///
  /// In en, this message translates to:
  /// **'Race'**
  String get navRace;

  /// No description provided for @navCallCenter.
  ///
  /// In en, this message translates to:
  /// **'Call Center'**
  String get navCallCenter;

  /// No description provided for @navProfile.
  ///
  /// In en, this message translates to:
  /// **'My Profile'**
  String get navProfile;

  /// Screen reader label of a tab with unread items.
  ///
  /// In en, this message translates to:
  /// **'{label}, {count} new'**
  String navBadgeNew(String label, int count);

  /// No description provided for @biometricFaceUnlock.
  ///
  /// In en, this message translates to:
  /// **'face unlock'**
  String get biometricFaceUnlock;

  /// No description provided for @biometricFingerprint.
  ///
  /// In en, this message translates to:
  /// **'fingerprint'**
  String get biometricFingerprint;

  /// No description provided for @biometricOther.
  ///
  /// In en, this message translates to:
  /// **'biometrics'**
  String get biometricOther;

  /// No description provided for @biometricReason.
  ///
  /// In en, this message translates to:
  /// **'Log in to MIZAN'**
  String get biometricReason;

  /// No description provided for @biometricOfferTitle.
  ///
  /// In en, this message translates to:
  /// **'Log in with {method}?'**
  String biometricOfferTitle(String method);

  /// No description provided for @biometricOfferBody.
  ///
  /// In en, this message translates to:
  /// **'Next time, tap the login button and use {method} instead of typing your password. You can still use the password.'**
  String biometricOfferBody(String method);

  /// No description provided for @biometricUse.
  ///
  /// In en, this message translates to:
  /// **'Use {method}'**
  String biometricUse(String method);

  /// No description provided for @loginNeedHelp.
  ///
  /// In en, this message translates to:
  /// **'Need help? Ask your admin'**
  String get loginNeedHelp;

  /// No description provided for @loginWelcomeBack.
  ///
  /// In en, this message translates to:
  /// **'Welcome back'**
  String get loginWelcomeBack;

  /// No description provided for @loginWelcomeBackName.
  ///
  /// In en, this message translates to:
  /// **'Welcome back, {name}'**
  String loginWelcomeBackName(String name);

  /// No description provided for @loginTapToUseBiometric.
  ///
  /// In en, this message translates to:
  /// **'Tap the button below to log in with {method}.'**
  String loginTapToUseBiometric(String method);

  /// No description provided for @loginWithBiometric.
  ///
  /// In en, this message translates to:
  /// **'Log in with {method}'**
  String loginWithBiometric(String method);

  /// No description provided for @loginUsePassword.
  ///
  /// In en, this message translates to:
  /// **'Use password instead'**
  String get loginUsePassword;

  /// No description provided for @loginOtherWay.
  ///
  /// In en, this message translates to:
  /// **'Sign in another way'**
  String get loginOtherWay;

  /// No description provided for @loginUsername.
  ///
  /// In en, this message translates to:
  /// **'Username'**
  String get loginUsername;

  /// No description provided for @loginUsernameHint.
  ///
  /// In en, this message translates to:
  /// **'Enter username'**
  String get loginUsernameHint;

  /// No description provided for @loginUsernameMissing.
  ///
  /// In en, this message translates to:
  /// **'Enter your username.'**
  String get loginUsernameMissing;

  /// No description provided for @loginPassword.
  ///
  /// In en, this message translates to:
  /// **'Password'**
  String get loginPassword;

  /// No description provided for @loginPasswordHint.
  ///
  /// In en, this message translates to:
  /// **'Enter password'**
  String get loginPasswordHint;

  /// No description provided for @loginPasswordMissing.
  ///
  /// In en, this message translates to:
  /// **'Enter your password.'**
  String get loginPasswordMissing;

  /// No description provided for @loginShowPassword.
  ///
  /// In en, this message translates to:
  /// **'Show password'**
  String get loginShowPassword;

  /// No description provided for @loginHidePassword.
  ///
  /// In en, this message translates to:
  /// **'Hide password'**
  String get loginHidePassword;

  /// No description provided for @loginButton.
  ///
  /// In en, this message translates to:
  /// **'Log in'**
  String get loginButton;

  /// No description provided for @loginContinueWith.
  ///
  /// In en, this message translates to:
  /// **'Continue with {provider}'**
  String loginContinueWith(String provider);

  /// No description provided for @loginSheetTitle.
  ///
  /// In en, this message translates to:
  /// **'Sign in with your {provider} account'**
  String loginSheetTitle(String provider);

  /// No description provided for @loginWithPassword.
  ///
  /// In en, this message translates to:
  /// **'Sign in with username and password'**
  String get loginWithPassword;

  /// Button that opens the bank's own sign-in page in the browser.
  ///
  /// In en, this message translates to:
  /// **'Sign in through the {provider} portal'**
  String loginWithPortal(String provider);

  /// No description provided for @loginToday.
  ///
  /// In en, this message translates to:
  /// **'TODAY'**
  String get loginToday;

  /// No description provided for @loginHijri.
  ///
  /// In en, this message translates to:
  /// **'HIJRI'**
  String get loginHijri;

  /// No description provided for @loginMorning.
  ///
  /// In en, this message translates to:
  /// **'Good\nmorning.'**
  String get loginMorning;

  /// No description provided for @loginAfternoon.
  ///
  /// In en, this message translates to:
  /// **'Good\nafternoon.'**
  String get loginAfternoon;

  /// No description provided for @loginDusk.
  ///
  /// In en, this message translates to:
  /// **'Good\nevening.'**
  String get loginDusk;

  /// No description provided for @loginNight.
  ///
  /// In en, this message translates to:
  /// **'Good\nevening.'**
  String get loginNight;

  /// No description provided for @loginHello.
  ///
  /// In en, this message translates to:
  /// **'Hello\nthere.'**
  String get loginHello;

  /// No description provided for @loginMorningMonday.
  ///
  /// In en, this message translates to:
  /// **'New week. Make every sale count.'**
  String get loginMorningMonday;

  /// No description provided for @loginMorningMessage.
  ///
  /// In en, this message translates to:
  /// **'Fresh start. Make every sale count.'**
  String get loginMorningMessage;

  /// No description provided for @loginNoonMessage.
  ///
  /// In en, this message translates to:
  /// **'Halfway there. Keep the pace.'**
  String get loginNoonMessage;

  /// No description provided for @loginDuskMessage.
  ///
  /// In en, this message translates to:
  /// **'Wrap up strong before the day closes.'**
  String get loginDuskMessage;

  /// No description provided for @loginNightMessage.
  ///
  /// In en, this message translates to:
  /// **'Thanks for today’s work. Rest well.'**
  String get loginNightMessage;

  /// No description provided for @loginPlainMessage.
  ///
  /// In en, this message translates to:
  /// **'Make every sale count.'**
  String get loginPlainMessage;

  /// No description provided for @loginBannerRamadan.
  ///
  /// In en, this message translates to:
  /// **'Ramadan: prayer times on Home'**
  String get loginBannerRamadan;

  /// No description provided for @loginBannerRace.
  ///
  /// In en, this message translates to:
  /// **'Race season: fight for the Top Champions spot'**
  String get loginBannerRace;

  /// No description provided for @loginBannerDashboard.
  ///
  /// In en, this message translates to:
  /// **'Dashboard reports, sorted by category'**
  String get loginBannerDashboard;

  /// No description provided for @loginBannerChat.
  ///
  /// In en, this message translates to:
  /// **'Need help? Chat with the Call Center'**
  String get loginBannerChat;

  /// No description provided for @authWrongPassword.
  ///
  /// In en, this message translates to:
  /// **'Wrong username or password.'**
  String get authWrongPassword;

  /// No description provided for @authPasswordLoginOff.
  ///
  /// In en, this message translates to:
  /// **'Password sign-in is turned off on the server (MOBILE_PASSWORD_LOGIN).'**
  String get authPasswordLoginOff;

  /// No description provided for @authNotRegistered.
  ///
  /// In en, this message translates to:
  /// **'This account is not registered in MIZAN.'**
  String get authNotRegistered;

  /// No description provided for @authFailed.
  ///
  /// In en, this message translates to:
  /// **'Sign-in failed ({status}).'**
  String authFailed(int status);

  /// No description provided for @authWrongNip.
  ///
  /// In en, this message translates to:
  /// **'Wrong NIP or password.'**
  String get authWrongNip;

  /// No description provided for @authWrongCode.
  ///
  /// In en, this message translates to:
  /// **'The authenticator code is wrong or has expired. Try the newest one.'**
  String get authWrongCode;

  /// No description provided for @authBankLocked.
  ///
  /// In en, this message translates to:
  /// **'Too many wrong tries. Your account is locked for 30 minutes.'**
  String get authBankLocked;

  /// No description provided for @authBankNoAccess.
  ///
  /// In en, this message translates to:
  /// **'Your account has no access to MIZAN yet. Please contact IT.'**
  String get authBankNoAccess;

  /// No description provided for @authNotEmployee.
  ///
  /// In en, this message translates to:
  /// **'Your NIP is not in MIZAN\'s employee data yet. Please contact an admin.'**
  String get authNotEmployee;

  /// No description provided for @authDeactivated.
  ///
  /// In en, this message translates to:
  /// **'Your account is deactivated. Please contact an admin.'**
  String get authDeactivated;

  /// No description provided for @authBankUnavailable.
  ///
  /// In en, this message translates to:
  /// **'The Mega Syariah sign-in service can\'t be reached. Please try again.'**
  String get authBankUnavailable;

  /// No description provided for @loginNip.
  ///
  /// In en, this message translates to:
  /// **'NIP'**
  String get loginNip;

  /// No description provided for @loginNipHint.
  ///
  /// In en, this message translates to:
  /// **'Your NIP, with or without dots'**
  String get loginNipHint;

  /// No description provided for @loginNipMissing.
  ///
  /// In en, this message translates to:
  /// **'Enter your NIP.'**
  String get loginNipMissing;

  /// No description provided for @loginCode.
  ///
  /// In en, this message translates to:
  /// **'Authenticator code'**
  String get loginCode;

  /// No description provided for @loginCodeHint.
  ///
  /// In en, this message translates to:
  /// **'6 digits from your authenticator app'**
  String get loginCodeHint;

  /// No description provided for @loginCodeMissing.
  ///
  /// In en, this message translates to:
  /// **'Enter the code from your authenticator app.'**
  String get loginCodeMissing;

  /// No description provided for @authUseAccount.
  ///
  /// In en, this message translates to:
  /// **'This account signs in with its MIZAN username and password.'**
  String get authUseAccount;

  /// No description provided for @loginNipOrUsername.
  ///
  /// In en, this message translates to:
  /// **'NIP or username'**
  String get loginNipOrUsername;

  /// No description provided for @loginNipOrUsernameHint.
  ///
  /// In en, this message translates to:
  /// **'Your NIP, or the MIZAN username from your admin'**
  String get loginNipOrUsernameHint;

  /// No description provided for @loginNipOrUsernameMissing.
  ///
  /// In en, this message translates to:
  /// **'Enter your NIP or username.'**
  String get loginNipOrUsernameMissing;

  /// No description provided for @authServerUnreachable.
  ///
  /// In en, this message translates to:
  /// **'Can\'t reach the server at {url}.'**
  String authServerUnreachable(String url);

  /// No description provided for @authPageNotOpened.
  ///
  /// In en, this message translates to:
  /// **'Couldn\'t open the sign-in page. Please try again.'**
  String get authPageNotOpened;

  /// No description provided for @authNotVerified.
  ///
  /// In en, this message translates to:
  /// **'The sign-in could not be checked. Please try again.'**
  String get authNotVerified;

  /// No description provided for @authSessionEnded.
  ///
  /// In en, this message translates to:
  /// **'Your session has ended. Please sign in again.'**
  String get authSessionEnded;

  /// No description provided for @signupWaitingTitle.
  ///
  /// In en, this message translates to:
  /// **'Waiting for approval'**
  String get signupWaitingTitle;

  /// No description provided for @signupTitle.
  ///
  /// In en, this message translates to:
  /// **'Complete your profile'**
  String get signupTitle;

  /// No description provided for @signupThanks.
  ///
  /// In en, this message translates to:
  /// **'Thanks!'**
  String get signupThanks;

  /// No description provided for @signupThanksName.
  ///
  /// In en, this message translates to:
  /// **'Thanks, {name}!'**
  String signupThanksName(String name);

  /// No description provided for @signupWaitingMatched.
  ///
  /// In en, this message translates to:
  /// **'We found you in the employee data. An admin confirms it, and you get a notification when your account is ready. Until then the app stays locked.'**
  String get signupWaitingMatched;

  /// No description provided for @signupWaitingSent.
  ///
  /// In en, this message translates to:
  /// **'Your profile was sent. An admin checks it, and you get a notification when your account is approved. Until then the app stays locked.'**
  String get signupWaitingSent;

  /// No description provided for @signupCheckAgain.
  ///
  /// In en, this message translates to:
  /// **'Check again'**
  String get signupCheckAgain;

  /// No description provided for @signupEdit.
  ///
  /// In en, this message translates to:
  /// **'Change my profile'**
  String get signupEdit;

  /// No description provided for @signupFormNotLoaded.
  ///
  /// In en, this message translates to:
  /// **'Couldn\'t load the form. Check the connection and try again.'**
  String get signupFormNotLoaded;

  /// No description provided for @signupBranch.
  ///
  /// In en, this message translates to:
  /// **'Branch'**
  String get signupBranch;

  /// No description provided for @signupBranchSearch.
  ///
  /// In en, this message translates to:
  /// **'Search branch name or code'**
  String get signupBranchSearch;

  /// No description provided for @signupBranchHelp.
  ///
  /// In en, this message translates to:
  /// **'Needed when you have no NIP'**
  String get signupBranchHelp;

  /// No description provided for @signupChoose.
  ///
  /// In en, this message translates to:
  /// **'Choose'**
  String get signupChoose;

  /// No description provided for @signupNameMissing.
  ///
  /// In en, this message translates to:
  /// **'Enter your full name.'**
  String get signupNameMissing;

  /// No description provided for @signupBranchMissing.
  ///
  /// In en, this message translates to:
  /// **'Pick your branch, or enter your NIP.'**
  String get signupBranchMissing;

  /// No description provided for @signupOffline.
  ///
  /// In en, this message translates to:
  /// **'You\'re offline. Try again when you\'re connected.'**
  String get signupOffline;

  /// No description provided for @signupNotSent.
  ///
  /// In en, this message translates to:
  /// **'Couldn\'t send your profile ({status}). Please try again.'**
  String signupNotSent(int status);

  /// No description provided for @signupRejected.
  ///
  /// In en, this message translates to:
  /// **'Your sign-up was not approved'**
  String get signupRejected;

  /// No description provided for @signupRejectedFix.
  ///
  /// In en, this message translates to:
  /// **'Fix your profile and send it again.'**
  String get signupRejectedFix;

  /// No description provided for @signupIntro.
  ///
  /// In en, this message translates to:
  /// **'You signed in with Google for the first time. Enter your NIP and name as in the employee data, or without a NIP your name and branch. An admin checks it before you can use MIZAN.'**
  String get signupIntro;

  /// No description provided for @signupNip.
  ///
  /// In en, this message translates to:
  /// **'NIP'**
  String get signupNip;

  /// No description provided for @signupNipHelp.
  ///
  /// In en, this message translates to:
  /// **'As on your employee card, with or without dots'**
  String get signupNipHelp;

  /// No description provided for @signupFullName.
  ///
  /// In en, this message translates to:
  /// **'Full name'**
  String get signupFullName;

  /// No description provided for @signupJobTitle.
  ///
  /// In en, this message translates to:
  /// **'Job title (optional)'**
  String get signupJobTitle;

  /// No description provided for @signupJobTitleHelp.
  ///
  /// In en, this message translates to:
  /// **'Only needed if you are not in the employee data'**
  String get signupJobTitleHelp;

  /// No description provided for @signupSalesCode.
  ///
  /// In en, this message translates to:
  /// **'Sales code (optional)'**
  String get signupSalesCode;

  /// No description provided for @signupSalesCodeHelp.
  ///
  /// In en, this message translates to:
  /// **'If you have one: used for Race, RM Workstation and your customers.'**
  String get signupSalesCodeHelp;

  /// No description provided for @signupSend.
  ///
  /// In en, this message translates to:
  /// **'Send for approval'**
  String get signupSend;

  /// No description provided for @lockUpdateTitle.
  ///
  /// In en, this message translates to:
  /// **'Update required'**
  String get lockUpdateTitle;

  /// No description provided for @lockMaintenanceTitle.
  ///
  /// In en, this message translates to:
  /// **'Under maintenance'**
  String get lockMaintenanceTitle;

  /// No description provided for @lockUpdateMessage.
  ///
  /// In en, this message translates to:
  /// **'A newer version of MIZAN is needed to continue.'**
  String get lockUpdateMessage;

  /// No description provided for @lockMaintenanceMessage.
  ///
  /// In en, this message translates to:
  /// **'We\'re improving MIZAN. Please try again later.'**
  String get lockMaintenanceMessage;

  /// No description provided for @lockMaintenanceHeadline.
  ///
  /// In en, this message translates to:
  /// **'Back\nsoon.'**
  String get lockMaintenanceHeadline;

  /// No description provided for @lockUpdateHeadline.
  ///
  /// In en, this message translates to:
  /// **'Time to\nupdate.'**
  String get lockUpdateHeadline;

  /// No description provided for @lockBackAroundLabel.
  ///
  /// In en, this message translates to:
  /// **'BACK AROUND'**
  String get lockBackAroundLabel;

  /// No description provided for @lockYourVersion.
  ///
  /// In en, this message translates to:
  /// **'YOUR VERSION'**
  String get lockYourVersion;

  /// No description provided for @lockNeededVersion.
  ///
  /// In en, this message translates to:
  /// **'NEEDED'**
  String get lockNeededVersion;

  /// No description provided for @lockNeededValue.
  ///
  /// In en, this message translates to:
  /// **'{version} or newer'**
  String lockNeededValue(String version);

  /// No description provided for @lockOlderVersion.
  ///
  /// In en, this message translates to:
  /// **'an older version'**
  String get lockOlderVersion;

  /// No description provided for @lockUpdateNow.
  ///
  /// In en, this message translates to:
  /// **'Update now'**
  String get lockUpdateNow;

  /// No description provided for @lockAlreadyUpdated.
  ///
  /// In en, this message translates to:
  /// **'I already updated'**
  String get lockAlreadyUpdated;

  /// No description provided for @updateOfferTitle.
  ///
  /// In en, this message translates to:
  /// **'MIZAN {version} is available'**
  String updateOfferTitle(String version);

  /// No description provided for @updateOfferMessage.
  ///
  /// In en, this message translates to:
  /// **'Update for the newest features and fixes.'**
  String get updateOfferMessage;

  /// No description provided for @updateOfferButton.
  ///
  /// In en, this message translates to:
  /// **'Update'**
  String get updateOfferButton;

  /// No description provided for @commonOpen.
  ///
  /// In en, this message translates to:
  /// **'Open'**
  String get commonOpen;

  /// No description provided for @commonSave.
  ///
  /// In en, this message translates to:
  /// **'Save'**
  String get commonSave;

  /// No description provided for @commonNoData.
  ///
  /// In en, this message translates to:
  /// **'No data'**
  String get commonNoData;

  /// No description provided for @commonRankOf.
  ///
  /// In en, this message translates to:
  /// **'of {total}'**
  String commonRankOf(String total);

  /// No description provided for @homeGoodMorning.
  ///
  /// In en, this message translates to:
  /// **'Good morning'**
  String get homeGoodMorning;

  /// No description provided for @homeGoodAfternoon.
  ///
  /// In en, this message translates to:
  /// **'Good afternoon'**
  String get homeGoodAfternoon;

  /// No description provided for @homeGoodEvening.
  ///
  /// In en, this message translates to:
  /// **'Good evening'**
  String get homeGoodEvening;

  /// No description provided for @homeGoodNight.
  ///
  /// In en, this message translates to:
  /// **'Good night'**
  String get homeGoodNight;

  /// No description provided for @homeGreetingName.
  ///
  /// In en, this message translates to:
  /// **'{greeting}, {name}'**
  String homeGreetingName(String greeting, String name);

  /// No description provided for @homeNotifications.
  ///
  /// In en, this message translates to:
  /// **'Notifications'**
  String get homeNotifications;

  /// No description provided for @homeNotificationsUnread.
  ///
  /// In en, this message translates to:
  /// **'Notifications, {count} unread'**
  String homeNotificationsUnread(int count);

  /// No description provided for @homeRaceToday.
  ///
  /// In en, this message translates to:
  /// **'Your race today'**
  String get homeRaceToday;

  /// No description provided for @homeHelp.
  ///
  /// In en, this message translates to:
  /// **'Help'**
  String get homeHelp;

  /// No description provided for @homeMaintenance.
  ///
  /// In en, this message translates to:
  /// **'Dashboard maintenance'**
  String get homeMaintenance;

  /// No description provided for @homeDashboards.
  ///
  /// In en, this message translates to:
  /// **'Dashboards'**
  String get homeDashboards;

  /// No description provided for @homeSeeAll.
  ///
  /// In en, this message translates to:
  /// **'See all'**
  String get homeSeeAll;

  /// No description provided for @homeRaceNotLoaded.
  ///
  /// In en, this message translates to:
  /// **'Couldn\'t load the race.'**
  String get homeRaceNotLoaded;

  /// No description provided for @homeNotRanked.
  ///
  /// In en, this message translates to:
  /// **'You\'re not in this ranking yet.'**
  String get homeNotRanked;

  /// No description provided for @homeLeading.
  ///
  /// In en, this message translates to:
  /// **'Leading: {name}'**
  String homeLeading(String name);

  /// No description provided for @homeYouLead.
  ///
  /// In en, this message translates to:
  /// **'You\'re leading. Keep it up!'**
  String get homeYouLead;

  /// No description provided for @homeNeedHelp.
  ///
  /// In en, this message translates to:
  /// **'Need help?'**
  String get homeNeedHelp;

  /// No description provided for @homeNeedHelpBody.
  ///
  /// In en, this message translates to:
  /// **'Find answers, or reach a Call Center.'**
  String get homeNeedHelpBody;

  /// No description provided for @homeNewReplies.
  ///
  /// In en, this message translates to:
  /// **'{count, plural, =1{1 new reply} other{{count} new replies}}'**
  String homeNewReplies(int count);

  /// No description provided for @homeDashboardsLive.
  ///
  /// In en, this message translates to:
  /// **'All your dashboards are live'**
  String get homeDashboardsLive;

  /// No description provided for @homeDashboardsWaiting.
  ///
  /// In en, this message translates to:
  /// **'{count, plural, =1{1 dashboard waits for your check} other{{count} dashboards wait for your check}}'**
  String homeDashboardsWaiting(int count);

  /// No description provided for @homeNextTakedown.
  ///
  /// In en, this message translates to:
  /// **'Next takedown {time}'**
  String homeNextTakedown(String time);

  /// No description provided for @homeHiddenUntilFinish.
  ///
  /// In en, this message translates to:
  /// **'Hidden from users until you tap Finish'**
  String get homeHiddenUntilFinish;

  /// No description provided for @profileHelp.
  ///
  /// In en, this message translates to:
  /// **'Help'**
  String get profileHelp;

  /// No description provided for @profileReligion.
  ///
  /// In en, this message translates to:
  /// **'Religion'**
  String get profileReligion;

  /// No description provided for @profileNotSet.
  ///
  /// In en, this message translates to:
  /// **'Not set'**
  String get profileNotSet;

  /// No description provided for @profileAdzan.
  ///
  /// In en, this message translates to:
  /// **'Adzan'**
  String get profileAdzan;

  /// No description provided for @profileAdzanBody.
  ///
  /// In en, this message translates to:
  /// **'Play the call to prayer at the five daily prayers'**
  String get profileAdzanBody;

  /// No description provided for @profilePhotoUpdated.
  ///
  /// In en, this message translates to:
  /// **'Photo updated.'**
  String get profilePhotoUpdated;

  /// No description provided for @profilePhotoFailed.
  ///
  /// In en, this message translates to:
  /// **'Couldn\'t update your photo. Please try again.'**
  String get profilePhotoFailed;

  /// No description provided for @profileTooManyChanges.
  ///
  /// In en, this message translates to:
  /// **'Too many changes. Try again later.'**
  String get profileTooManyChanges;

  /// No description provided for @profileOffline.
  ///
  /// In en, this message translates to:
  /// **'Can\'t reach the server.'**
  String get profileOffline;

  /// No description provided for @profileSignOutTitle.
  ///
  /// In en, this message translates to:
  /// **'Sign out?'**
  String get profileSignOutTitle;

  /// No description provided for @profileSignOutBody.
  ///
  /// In en, this message translates to:
  /// **'You will need to sign in again to use MIZAN.'**
  String get profileSignOutBody;

  /// No description provided for @profileViewPhoto.
  ///
  /// In en, this message translates to:
  /// **'View photo'**
  String get profileViewPhoto;

  /// No description provided for @profileAddPhoto.
  ///
  /// In en, this message translates to:
  /// **'Add photo'**
  String get profileAddPhoto;

  /// No description provided for @profileChangePhoto.
  ///
  /// In en, this message translates to:
  /// **'Change photo'**
  String get profileChangePhoto;

  /// No description provided for @profilePhotoTitle.
  ///
  /// In en, this message translates to:
  /// **'Profile photo'**
  String get profilePhotoTitle;

  /// No description provided for @profilePhotoNotLoaded.
  ///
  /// In en, this message translates to:
  /// **'Can\'t load the photo.'**
  String get profilePhotoNotLoaded;

  /// No description provided for @profileAsOfMonth.
  ///
  /// In en, this message translates to:
  /// **'As of {month} {year}'**
  String profileAsOfMonth(String month, int year);

  /// No description provided for @profileAsOfDate.
  ///
  /// In en, this message translates to:
  /// **'As of {date}'**
  String profileAsOfDate(String date);

  /// No description provided for @profilePortfolioNotLoaded.
  ///
  /// In en, this message translates to:
  /// **'Couldn\'t load your portfolio.'**
  String get profilePortfolioNotLoaded;

  /// No description provided for @profileAcquiredThrough.
  ///
  /// In en, this message translates to:
  /// **'Acquired in {year} through {month}'**
  String profileAcquiredThrough(int year, String month);

  /// No description provided for @profileBalanceAtEnd.
  ///
  /// In en, this message translates to:
  /// **'Balance at the end of {month}'**
  String profileBalanceAtEnd(String month);

  /// No description provided for @profileNothingAcquired.
  ///
  /// In en, this message translates to:
  /// **'Nothing acquired in {month}'**
  String profileNothingAcquired(String month);

  /// No description provided for @profileAcquiredIn.
  ///
  /// In en, this message translates to:
  /// **'+{amount} in {month}'**
  String profileAcquiredIn(String amount, String month);

  /// No description provided for @profileSameAs.
  ///
  /// In en, this message translates to:
  /// **'Same as {month}'**
  String profileSameAs(String month);

  /// No description provided for @profileVersus.
  ///
  /// In en, this message translates to:
  /// **'{change} vs {month}'**
  String profileVersus(String change, String month);

  /// No description provided for @profileRankIn.
  ///
  /// In en, this message translates to:
  /// **'Rank in {role}'**
  String profileRankIn(String role);

  /// No description provided for @profileRankOverall.
  ///
  /// In en, this message translates to:
  /// **'Rank overall'**
  String get profileRankOverall;

  /// No description provided for @profileRunningTotal.
  ///
  /// In en, this message translates to:
  /// **'Running total since January {year}, as in the season race. Tap a month for its value.'**
  String profileRunningTotal(int year);

  /// No description provided for @profileMonthEnd.
  ///
  /// In en, this message translates to:
  /// **'Month-end balance, last 12 months. Tap a month for its value.'**
  String get profileMonthEnd;

  /// No description provided for @profileBestMonth.
  ///
  /// In en, this message translates to:
  /// **'Best month'**
  String get profileBestMonth;

  /// No description provided for @profileHighest.
  ///
  /// In en, this message translates to:
  /// **'Highest Performance'**
  String get profileHighest;

  /// No description provided for @profileNoPortfolio.
  ///
  /// In en, this message translates to:
  /// **'No portfolio yet'**
  String get profileNoPortfolio;

  /// No description provided for @profileNoPortfolioYet.
  ///
  /// In en, this message translates to:
  /// **'Your numbers show up here once the race data includes your sales code.'**
  String get profileNoPortfolioYet;

  /// No description provided for @profileNoSalesCode.
  ///
  /// In en, this message translates to:
  /// **'Ask your admin to add your sales code to see your portfolio.'**
  String get profileNoSalesCode;

  /// No description provided for @profileEmail.
  ///
  /// In en, this message translates to:
  /// **'Email'**
  String get profileEmail;

  /// No description provided for @profileSalesCode.
  ///
  /// In en, this message translates to:
  /// **'Sales code'**
  String get profileSalesCode;

  /// No description provided for @profileJobTitle.
  ///
  /// In en, this message translates to:
  /// **'Job title'**
  String get profileJobTitle;

  /// No description provided for @profileDivision.
  ///
  /// In en, this message translates to:
  /// **'Division'**
  String get profileDivision;

  /// No description provided for @profileBranch.
  ///
  /// In en, this message translates to:
  /// **'Branch'**
  String get profileBranch;

  /// No description provided for @profileArea.
  ///
  /// In en, this message translates to:
  /// **'Area'**
  String get profileArea;

  /// No description provided for @profileTotalOf.
  ///
  /// In en, this message translates to:
  /// **'Total {category}'**
  String profileTotalOf(String category);

  /// No description provided for @profileChartLabel.
  ///
  /// In en, this message translates to:
  /// **'Chart of the last {count} months. {summary}.'**
  String profileChartLabel(int count, String summary);

  /// No description provided for @profileChartRange.
  ///
  /// In en, this message translates to:
  /// **'From {from} to {to}'**
  String profileChartRange(String from, String to);

  /// No description provided for @workstationTotal.
  ///
  /// In en, this message translates to:
  /// **'Total'**
  String get workstationTotal;

  /// No description provided for @workstationTapToWiden.
  ///
  /// In en, this message translates to:
  /// **'Tap a column with » to see it in full.'**
  String get workstationTapToWiden;

  /// No description provided for @workstationSwipe.
  ///
  /// In en, this message translates to:
  /// **'Swipe the table to see every column; tap « to narrow a column.'**
  String get workstationSwipe;

  /// No description provided for @scrollMoreLeft.
  ///
  /// In en, this message translates to:
  /// **'More to the left'**
  String get scrollMoreLeft;

  /// No description provided for @scrollMoreRight.
  ///
  /// In en, this message translates to:
  /// **'More to the right'**
  String get scrollMoreRight;

  /// One notification standing for the rest when many were missed at once
  ///
  /// In en, this message translates to:
  /// **'{count, plural, =1{1 more notification} other{{count} more notifications}}'**
  String missedMore(int count);

  /// No description provided for @religionTitle.
  ///
  /// In en, this message translates to:
  /// **'Your religion'**
  String get religionTitle;

  /// No description provided for @religionBody.
  ///
  /// In en, this message translates to:
  /// **'MIZAN uses this for features like the adzan at prayer times.'**
  String get religionBody;

  /// No description provided for @religionNotSaved.
  ///
  /// In en, this message translates to:
  /// **'Couldn\'t save. Please try again.'**
  String get religionNotSaved;

  /// No description provided for @religionNotLoaded.
  ///
  /// In en, this message translates to:
  /// **'Couldn\'t load the list. Check your connection and try again.'**
  String get religionNotLoaded;

  /// No description provided for @dashOther.
  ///
  /// In en, this message translates to:
  /// **'Other'**
  String get dashOther;

  /// No description provided for @dashReasonDataWrong.
  ///
  /// In en, this message translates to:
  /// **'Data looks wrong'**
  String get dashReasonDataWrong;

  /// No description provided for @dashReasonNotLoading.
  ///
  /// In en, this message translates to:
  /// **'Doesn\'t load'**
  String get dashReasonNotLoading;

  /// No description provided for @dashReasonFilter.
  ///
  /// In en, this message translates to:
  /// **'Filter not right for me'**
  String get dashReasonFilter;

  /// No description provided for @dashReasonOther.
  ///
  /// In en, this message translates to:
  /// **'Something else'**
  String get dashReasonOther;

  /// No description provided for @dashBubbleStart.
  ///
  /// In en, this message translates to:
  /// **'Let\'s check your reports!'**
  String get dashBubbleStart;

  /// No description provided for @dashBubbleKeepGoing.
  ///
  /// In en, this message translates to:
  /// **'Keep going!'**
  String get dashBubbleKeepGoing;

  /// No description provided for @dashBubbleNice.
  ///
  /// In en, this message translates to:
  /// **'Nice work!'**
  String get dashBubbleNice;

  /// No description provided for @dashEveryCategory.
  ///
  /// In en, this message translates to:
  /// **'That\'s every category'**
  String get dashEveryCategory;

  /// No description provided for @dashLastOpened.
  ///
  /// In en, this message translates to:
  /// **'Last opened'**
  String get dashLastOpened;

  /// No description provided for @dashSearchNoMatch.
  ///
  /// In en, this message translates to:
  /// **'No dashboards match \"{query}\".'**
  String dashSearchNoMatch(String query);

  /// No description provided for @dashDidYouMean.
  ///
  /// In en, this message translates to:
  /// **'Did you mean '**
  String get dashDidYouMean;

  /// No description provided for @dashAllIn.
  ///
  /// In en, this message translates to:
  /// **'All in {category}'**
  String dashAllIn(String category);

  /// No description provided for @dashSeeAllResults.
  ///
  /// In en, this message translates to:
  /// **'See all {count} results for \"{query}\"'**
  String dashSeeAllResults(int count, String query);

  /// No description provided for @dashRecentlyViewed.
  ///
  /// In en, this message translates to:
  /// **'Recently viewed'**
  String get dashRecentlyViewed;

  /// No description provided for @dashCategories.
  ///
  /// In en, this message translates to:
  /// **'Categories'**
  String get dashCategories;

  /// No description provided for @dashSearchHint.
  ///
  /// In en, this message translates to:
  /// **'Type a dashboard name, a category or a word from its description.'**
  String get dashSearchHint;

  /// No description provided for @dashSearch.
  ///
  /// In en, this message translates to:
  /// **'Search dashboards'**
  String get dashSearch;

  /// No description provided for @dashReportNotOpened.
  ///
  /// In en, this message translates to:
  /// **'Couldn\'t open the report.'**
  String get dashReportNotOpened;

  /// No description provided for @dashFilterFailed.
  ///
  /// In en, this message translates to:
  /// **'Couldn\'t apply the filter.'**
  String get dashFilterFailed;

  /// No description provided for @dashReportSent.
  ///
  /// In en, this message translates to:
  /// **'Thanks. Your report was sent to the admin.'**
  String get dashReportSent;

  /// No description provided for @dashReportProblem.
  ///
  /// In en, this message translates to:
  /// **'Report a problem'**
  String get dashReportProblem;

  /// No description provided for @dashFilterAll.
  ///
  /// In en, this message translates to:
  /// **'All'**
  String get dashFilterAll;

  /// No description provided for @dashFilterSearch.
  ///
  /// In en, this message translates to:
  /// **'Search {filter}'**
  String dashFilterSearch(String filter);

  /// No description provided for @dashHiddenUntilFinished.
  ///
  /// In en, this message translates to:
  /// **'Hidden from users until it is finished.'**
  String get dashHiddenUntilFinished;

  /// No description provided for @dashHiddenCheckFinish.
  ///
  /// In en, this message translates to:
  /// **'Hidden from users. Check it, then tap Finish.'**
  String get dashHiddenCheckFinish;

  /// Banner on an open dashboard its maintainers just took down to update
  ///
  /// In en, this message translates to:
  /// **'This dashboard is being updated. The numbers may change soon.'**
  String get dashBeingUpdated;

  /// No description provided for @dashUpdated.
  ///
  /// In en, this message translates to:
  /// **'This dashboard was updated.'**
  String get dashUpdated;

  /// No description provided for @dashReload.
  ///
  /// In en, this message translates to:
  /// **'Reload'**
  String get dashReload;

  /// No description provided for @maintFinish.
  ///
  /// In en, this message translates to:
  /// **'Finish'**
  String get maintFinish;

  /// No description provided for @dashReportTooMany.
  ///
  /// In en, this message translates to:
  /// **'You\'ve sent several reports already. Try again later.'**
  String get dashReportTooMany;

  /// No description provided for @dashReportFailed.
  ///
  /// In en, this message translates to:
  /// **'Couldn\'t send the report. Check your connection and try again.'**
  String get dashReportFailed;

  /// No description provided for @dashReportWhat.
  ///
  /// In en, this message translates to:
  /// **'What did you see? (optional)'**
  String get dashReportWhat;

  /// No description provided for @dashAddScreenshot.
  ///
  /// In en, this message translates to:
  /// **'Add screenshot'**
  String get dashAddScreenshot;

  /// No description provided for @dashSending.
  ///
  /// In en, this message translates to:
  /// **'Sending…'**
  String get dashSending;

  /// No description provided for @dashSendReport.
  ///
  /// In en, this message translates to:
  /// **'Send report'**
  String get dashSendReport;

  /// No description provided for @dashScreenshot.
  ///
  /// In en, this message translates to:
  /// **'Screenshot'**
  String get dashScreenshot;

  /// No description provided for @dashScreenshotAttached.
  ///
  /// In en, this message translates to:
  /// **'Screenshot attached'**
  String get dashScreenshotAttached;

  /// No description provided for @dashRemoveScreenshot.
  ///
  /// In en, this message translates to:
  /// **'Remove screenshot'**
  String get dashRemoveScreenshot;

  /// No description provided for @dashNotLoaded.
  ///
  /// In en, this message translates to:
  /// **'Couldn\'t load the dashboards.'**
  String get dashNotLoaded;

  /// No description provided for @dashNoResults.
  ///
  /// In en, this message translates to:
  /// **'No results for \"{query}\"'**
  String dashNoResults(String query);

  /// No description provided for @dashResults.
  ///
  /// In en, this message translates to:
  /// **'{count, plural, =1{1 result for \"{query}\"} other{{count} results for \"{query}\"}}'**
  String dashResults(int count, String query);

  /// No description provided for @dashClear.
  ///
  /// In en, this message translates to:
  /// **'Clear'**
  String get dashClear;

  /// No description provided for @dashTryHint.
  ///
  /// In en, this message translates to:
  /// **'Try \"{hint}\", or another word from the title.'**
  String dashTryHint(String hint);

  /// No description provided for @dashTryAnother.
  ///
  /// In en, this message translates to:
  /// **'Try another word from the title or category.'**
  String get dashTryAnother;

  /// No description provided for @dashShowAll.
  ///
  /// In en, this message translates to:
  /// **'Show all'**
  String get dashShowAll;

  /// No description provided for @dashLoading.
  ///
  /// In en, this message translates to:
  /// **'Loading dashboards'**
  String get dashLoading;

  /// No description provided for @dashCategoriesHint.
  ///
  /// In en, this message translates to:
  /// **'Tap one to see its reports'**
  String get dashCategoriesHint;

  /// No description provided for @dashMoreCategories.
  ///
  /// In en, this message translates to:
  /// **'More categories'**
  String get dashMoreCategories;

  /// No description provided for @dashContinueTitle.
  ///
  /// In en, this message translates to:
  /// **'Continue where you left off: {title}'**
  String dashContinueTitle(String title);

  /// No description provided for @dashContinue.
  ///
  /// In en, this message translates to:
  /// **'Continue where you left off'**
  String get dashContinue;

  /// No description provided for @dashEmpty.
  ///
  /// In en, this message translates to:
  /// **'No dashboards yet'**
  String get dashEmpty;

  /// No description provided for @dashEmptyBody.
  ///
  /// In en, this message translates to:
  /// **'Reports your admin shares with you will show up here.'**
  String get dashEmptyBody;

  /// No description provided for @dashUnavailable.
  ///
  /// In en, this message translates to:
  /// **'Sorry, this dashboard isn\'t available yet'**
  String get dashUnavailable;

  /// No description provided for @dashUnavailableBody.
  ///
  /// In en, this message translates to:
  /// **'It\'s being checked before it opens today. Please come back a little later.'**
  String get dashUnavailableBody;

  /// No description provided for @dashPreparing.
  ///
  /// In en, this message translates to:
  /// **'Preparing'**
  String get dashPreparing;

  /// No description provided for @dashBeingPrepared.
  ///
  /// In en, this message translates to:
  /// **'Being prepared'**
  String get dashBeingPrepared;

  /// No description provided for @dashCategoryEmpty.
  ///
  /// In en, this message translates to:
  /// **'No reports in this category anymore.'**
  String get dashCategoryEmpty;

  /// No description provided for @maintNotSaved.
  ///
  /// In en, this message translates to:
  /// **'Couldn\'t save. Check your connection.'**
  String get maintNotSaved;

  /// No description provided for @maintIsLive.
  ///
  /// In en, this message translates to:
  /// **'\"{title}\" is live for users.'**
  String maintIsLive(String title);

  /// No description provided for @maintFinishAllTitle.
  ///
  /// In en, this message translates to:
  /// **'Finish all {count} dashboards?'**
  String maintFinishAllTitle(int count);

  /// No description provided for @maintFinishAllBody.
  ///
  /// In en, this message translates to:
  /// **'Users will see them again right away. Only do this after you have checked each one.'**
  String get maintFinishAllBody;

  /// No description provided for @maintFinishAll.
  ///
  /// In en, this message translates to:
  /// **'Finish all'**
  String get maintFinishAll;

  /// No description provided for @maintAllLive.
  ///
  /// In en, this message translates to:
  /// **'All your dashboards are live for users.'**
  String get maintAllLive;

  /// No description provided for @maintIsHidden.
  ///
  /// In en, this message translates to:
  /// **'\"{title}\" is hidden until you tap Finish.'**
  String maintIsHidden(String title);

  /// No description provided for @maintNoneAssigned.
  ///
  /// In en, this message translates to:
  /// **'No dashboards are assigned to you.'**
  String get maintNoneAssigned;

  /// No description provided for @maintFinishAllCount.
  ///
  /// In en, this message translates to:
  /// **'Finish all ({count})'**
  String maintFinishAllCount(int count);

  /// No description provided for @maintDailyTakedown.
  ///
  /// In en, this message translates to:
  /// **'Taken down every day at 06:00 WIB.'**
  String get maintDailyTakedown;

  /// No description provided for @maintNextTakedown.
  ///
  /// In en, this message translates to:
  /// **'Next takedown {time}.'**
  String maintNextTakedown(String time);

  /// No description provided for @maintHidden.
  ///
  /// In en, this message translates to:
  /// **'Hidden from users'**
  String get maintHidden;

  /// No description provided for @maintHiddenSince.
  ///
  /// In en, this message translates to:
  /// **'Hidden from users since {time}'**
  String maintHiddenSince(String time);

  /// No description provided for @maintLive.
  ///
  /// In en, this message translates to:
  /// **'Live for users'**
  String get maintLive;

  /// No description provided for @maintCheck.
  ///
  /// In en, this message translates to:
  /// **'Check'**
  String get maintCheck;

  /// No description provided for @maintTakeDown.
  ///
  /// In en, this message translates to:
  /// **'Take down'**
  String get maintTakeDown;

  /// No description provided for @maintTakeDownTitle.
  ///
  /// In en, this message translates to:
  /// **'Take down \"{title}\"?'**
  String maintTakeDownTitle(String title);

  /// No description provided for @maintTakeDownBody.
  ///
  /// In en, this message translates to:
  /// **'Users will see \"not available yet\" until every maintainer taps Finish.'**
  String get maintTakeDownBody;

  /// No description provided for @maintReason.
  ///
  /// In en, this message translates to:
  /// **'Reason (optional)'**
  String get maintReason;

  /// No description provided for @maintReasonHint.
  ///
  /// In en, this message translates to:
  /// **'e.g. Data not updated yet'**
  String get maintReasonHint;

  /// No description provided for @homeWaitingOthers.
  ///
  /// In en, this message translates to:
  /// **'{count, plural, =1{1 dashboard waits for another maintainer} other{{count} dashboards wait for other maintainers}}'**
  String homeWaitingOthers(int count);

  /// No description provided for @homeWaitingOthersHint.
  ///
  /// In en, this message translates to:
  /// **'You checked yours. They come back once the others tap Finish.'**
  String get homeWaitingOthersHint;

  /// Section of the maintenance page with the problems users reported
  ///
  /// In en, this message translates to:
  /// **'Reports'**
  String get maintReports;

  /// No description provided for @maintReportFrom.
  ///
  /// In en, this message translates to:
  /// **'From {name} · {time}'**
  String maintReportFrom(String name, String time);

  /// No description provided for @maintReportWaiting.
  ///
  /// In en, this message translates to:
  /// **'Taken down. This report closes once the dashboard is back for users.'**
  String get maintReportWaiting;

  /// No description provided for @maintReportClosed.
  ///
  /// In en, this message translates to:
  /// **'Report closed. {name} has been told.'**
  String maintReportClosed(String name);

  /// No description provided for @chatBoxOpen.
  ///
  /// In en, this message translates to:
  /// **'Open'**
  String get chatBoxOpen;

  /// No description provided for @chatAnsweringAs.
  ///
  /// In en, this message translates to:
  /// **'Employees see you as {name}.'**
  String chatAnsweringAs(String name);

  /// No description provided for @homeChatsAnswered.
  ///
  /// In en, this message translates to:
  /// **'No unread chats'**
  String get homeChatsAnswered;

  /// No description provided for @homeChatsUnread.
  ///
  /// In en, this message translates to:
  /// **'{count} chats waiting for your reply'**
  String homeChatsUnread(int count);

  /// No description provided for @homeChatsOpen.
  ///
  /// In en, this message translates to:
  /// **'{count} open'**
  String homeChatsOpen(int count);

  /// No description provided for @homeNoReports.
  ///
  /// In en, this message translates to:
  /// **'No open reports'**
  String get homeNoReports;

  /// No description provided for @homeReportsHelpdesk.
  ///
  /// In en, this message translates to:
  /// **'As the helpdesk you get every dashboard report.'**
  String get homeReportsHelpdesk;

  /// No description provided for @maintFollowUp.
  ///
  /// In en, this message translates to:
  /// **'Follow up'**
  String get maintFollowUp;

  /// No description provided for @maintFollowUpTitle.
  ///
  /// In en, this message translates to:
  /// **'Follow up for {name}'**
  String maintFollowUpTitle(String name);

  /// No description provided for @maintFollowUpHint.
  ///
  /// In en, this message translates to:
  /// **'What has been done or happens next'**
  String get maintFollowUpHint;

  /// No description provided for @maintFollowUpSend.
  ///
  /// In en, this message translates to:
  /// **'Send'**
  String get maintFollowUpSend;

  /// No description provided for @maintFollowUpSent.
  ///
  /// In en, this message translates to:
  /// **'Sent. {name} has been told.'**
  String maintFollowUpSent(String name);

  /// No description provided for @maintFinishReport.
  ///
  /// In en, this message translates to:
  /// **'Finish'**
  String get maintFinishReport;

  /// No description provided for @maintFinishReportTitle.
  ///
  /// In en, this message translates to:
  /// **'Finish this report?'**
  String get maintFinishReportTitle;

  /// No description provided for @maintFinishReportBody.
  ///
  /// In en, this message translates to:
  /// **'{name} will hear the report is done.'**
  String maintFinishReportBody(String name);

  /// No description provided for @maintFinishNote.
  ///
  /// In en, this message translates to:
  /// **'Message for the reporter (optional)'**
  String get maintFinishNote;

  /// No description provided for @maintReplyYou.
  ///
  /// In en, this message translates to:
  /// **'You'**
  String get maintReplyYou;

  /// No description provided for @maintCantOpen.
  ///
  /// In en, this message translates to:
  /// **'You can\'t open this dashboard.'**
  String get maintCantOpen;

  /// No description provided for @maintReportTakenDown.
  ///
  /// In en, this message translates to:
  /// **'\"{title}\" is hidden. The report closes once it\'s back.'**
  String maintReportTakenDown(String title);

  /// No description provided for @maintCheckedWaiting.
  ///
  /// In en, this message translates to:
  /// **'Checked. \"{title}\" comes back once {names} also tap Finish.'**
  String maintCheckedWaiting(String title, String names);

  /// No description provided for @maintYouChecked.
  ///
  /// In en, this message translates to:
  /// **'You checked · waiting for {names}'**
  String maintYouChecked(String names);

  /// No description provided for @maintAllChecked.
  ///
  /// In en, this message translates to:
  /// **'Checked. Dashboards you share come back once their other maintainers tap Finish.'**
  String get maintAllChecked;

  /// No description provided for @maintReportPhoto.
  ///
  /// In en, this message translates to:
  /// **'Screenshot from the reporter'**
  String get maintReportPhoto;

  /// No description provided for @homeReportsNew.
  ///
  /// In en, this message translates to:
  /// **'{count, plural, =1{1 new report} other{{count} new reports}}'**
  String homeReportsNew(int count);

  /// No description provided for @linkOpenTitle.
  ///
  /// In en, this message translates to:
  /// **'Open this link?'**
  String get linkOpenTitle;

  /// No description provided for @linkOpenBody.
  ///
  /// In en, this message translates to:
  /// **'This opens outside MIZAN.'**
  String get linkOpenBody;

  /// No description provided for @linkNotOpened.
  ///
  /// In en, this message translates to:
  /// **'Couldn\'t open the link.'**
  String get linkNotOpened;

  /// No description provided for @channelGeneral.
  ///
  /// In en, this message translates to:
  /// **'Campaigns, race updates and other news'**
  String get channelGeneral;

  /// No description provided for @channelChat.
  ///
  /// In en, this message translates to:
  /// **'New chat messages'**
  String get channelChat;

  /// No description provided for @channelAdzan.
  ///
  /// In en, this message translates to:
  /// **'The call to prayer at each prayer time'**
  String get channelAdzan;

  /// No description provided for @animationUnavailable.
  ///
  /// In en, this message translates to:
  /// **'Animation unavailable'**
  String get animationUnavailable;

  /// No description provided for @listNotLoaded.
  ///
  /// In en, this message translates to:
  /// **'Couldn\'t load the list.'**
  String get listNotLoaded;

  /// No description provided for @listNoMatches.
  ///
  /// In en, this message translates to:
  /// **'No matches.'**
  String get listNoMatches;

  /// No description provided for @photoTake.
  ///
  /// In en, this message translates to:
  /// **'Take photo'**
  String get photoTake;

  /// No description provided for @photoGallery.
  ///
  /// In en, this message translates to:
  /// **'Choose from gallery'**
  String get photoGallery;

  /// No description provided for @photoCameraDenied.
  ///
  /// In en, this message translates to:
  /// **'Can\'t open the camera. Check the camera permission.'**
  String get photoCameraDenied;

  /// No description provided for @photoLibraryDenied.
  ///
  /// In en, this message translates to:
  /// **'Can\'t open your photos. Check the photo permission.'**
  String get photoLibraryDenied;

  /// No description provided for @photoWrongType.
  ///
  /// In en, this message translates to:
  /// **'Only JPEG, PNG or WebP photos can be sent.'**
  String get photoWrongType;

  /// No description provided for @photoTooLarge.
  ///
  /// In en, this message translates to:
  /// **'This photo is too large.'**
  String get photoTooLarge;

  /// No description provided for @photoUnusable.
  ///
  /// In en, this message translates to:
  /// **'Couldn\'t use this photo. Try another one.'**
  String get photoUnusable;

  /// No description provided for @photoAdjust.
  ///
  /// In en, this message translates to:
  /// **'Adjust photo'**
  String get photoAdjust;

  /// No description provided for @photoAdjustHint.
  ///
  /// In en, this message translates to:
  /// **'Drag to move, pinch to zoom'**
  String get photoAdjustHint;

  /// No description provided for @photoUse.
  ///
  /// In en, this message translates to:
  /// **'Use photo'**
  String get photoUse;

  /// No description provided for @photoNotOpened.
  ///
  /// In en, this message translates to:
  /// **'Can\'t open this photo.'**
  String get photoNotOpened;

  /// No description provided for @lockStoreNotOpened.
  ///
  /// In en, this message translates to:
  /// **'Couldn\'t open the store.'**
  String get lockStoreNotOpened;

  /// No description provided for @commonLoading.
  ///
  /// In en, this message translates to:
  /// **'Loading…'**
  String get commonLoading;

  /// No description provided for @chatStatusWaiting.
  ///
  /// In en, this message translates to:
  /// **'Waiting'**
  String get chatStatusWaiting;

  /// No description provided for @chatStatusActive.
  ///
  /// In en, this message translates to:
  /// **'In progress'**
  String get chatStatusActive;

  /// No description provided for @chatStatusClosed.
  ///
  /// In en, this message translates to:
  /// **'Closed'**
  String get chatStatusClosed;

  /// No description provided for @chatSystem.
  ///
  /// In en, this message translates to:
  /// **'System'**
  String get chatSystem;

  /// No description provided for @chatLogOpened.
  ///
  /// In en, this message translates to:
  /// **'{who} started the chat'**
  String chatLogOpened(String who);

  /// No description provided for @chatLogClaimed.
  ///
  /// In en, this message translates to:
  /// **'{who} took the chat'**
  String chatLogClaimed(String who);

  /// No description provided for @chatLogTransferRequested.
  ///
  /// In en, this message translates to:
  /// **'{who} offered a transfer to {agent}'**
  String chatLogTransferRequested(String who, String agent);

  /// No description provided for @chatLogTransferAccepted.
  ///
  /// In en, this message translates to:
  /// **'{who} accepted the transfer from {agent}'**
  String chatLogTransferAccepted(String who, String agent);

  /// No description provided for @chatLogTransferDeclined.
  ///
  /// In en, this message translates to:
  /// **'{who} declined the transfer'**
  String chatLogTransferDeclined(String who);

  /// No description provided for @chatLogTransferExpired.
  ///
  /// In en, this message translates to:
  /// **'Transfer to {agent} was not answered'**
  String chatLogTransferExpired(String agent);

  /// No description provided for @chatLogTransferCancelled.
  ///
  /// In en, this message translates to:
  /// **'Transfer to {agent} was cancelled'**
  String chatLogTransferCancelled(String agent);

  /// No description provided for @chatLogReleased.
  ///
  /// In en, this message translates to:
  /// **'{who} put it back in the queue'**
  String chatLogReleased(String who);

  /// No description provided for @chatLogClosed.
  ///
  /// In en, this message translates to:
  /// **'{who} closed the chat'**
  String chatLogClosed(String who);

  /// No description provided for @chatLogReopened.
  ///
  /// In en, this message translates to:
  /// **'{who} reopened the chat'**
  String chatLogReopened(String who);

  /// No description provided for @chatLogReassigned.
  ///
  /// In en, this message translates to:
  /// **'{who} assigned the chat to {agent}'**
  String chatLogReassigned(String who, String agent);

  /// No description provided for @chatBoxClosed.
  ///
  /// In en, this message translates to:
  /// **'Closed'**
  String get chatBoxClosed;

  /// No description provided for @chatError.
  ///
  /// In en, this message translates to:
  /// **'Something went wrong ({status}).'**
  String chatError(String status);

  /// No description provided for @chatHistory.
  ///
  /// In en, this message translates to:
  /// **'Handling history'**
  String get chatHistory;

  /// No description provided for @chatNoHistory.
  ///
  /// In en, this message translates to:
  /// **'No history yet.'**
  String get chatNoHistory;

  /// No description provided for @chatConnecting.
  ///
  /// In en, this message translates to:
  /// **'Connecting…'**
  String get chatConnecting;

  /// No description provided for @chatNoneMine.
  ///
  /// In en, this message translates to:
  /// **'You\'re not handling any chats.'**
  String get chatNoneMine;

  /// No description provided for @chatNoneClosed.
  ///
  /// In en, this message translates to:
  /// **'No closed chats yet.'**
  String get chatNoneClosed;

  /// No description provided for @chatDoneTitle.
  ///
  /// In en, this message translates to:
  /// **'Mark as done?'**
  String get chatDoneTitle;

  /// No description provided for @chatCloseTitle.
  ///
  /// In en, this message translates to:
  /// **'Close this chat?'**
  String get chatCloseTitle;

  /// No description provided for @chatDoneBody.
  ///
  /// In en, this message translates to:
  /// **'If you still have a question, send another message to reopen it.'**
  String get chatDoneBody;

  /// No description provided for @chatCloseBody.
  ///
  /// In en, this message translates to:
  /// **'The requester can reopen it by sending a message.'**
  String get chatCloseBody;

  /// No description provided for @chatMarkDone.
  ///
  /// In en, this message translates to:
  /// **'Mark as done'**
  String get chatMarkDone;

  /// No description provided for @chatClose.
  ///
  /// In en, this message translates to:
  /// **'Close'**
  String get chatClose;

  /// No description provided for @chatClosed.
  ///
  /// In en, this message translates to:
  /// **'Chat closed.'**
  String get chatClosed;

  /// No description provided for @chatSendAgain.
  ///
  /// In en, this message translates to:
  /// **'Send again'**
  String get chatSendAgain;

  /// No description provided for @chatDelete.
  ///
  /// In en, this message translates to:
  /// **'Delete message'**
  String get chatDelete;

  /// No description provided for @chatTitle.
  ///
  /// In en, this message translates to:
  /// **'Chat'**
  String get chatTitle;

  /// No description provided for @chatFirstMessage.
  ///
  /// In en, this message translates to:
  /// **'Your first message goes to the queue'**
  String get chatFirstMessage;

  /// No description provided for @chatCloseMenu.
  ///
  /// In en, this message translates to:
  /// **'Close chat'**
  String get chatCloseMenu;

  /// No description provided for @chatFromHelpBot.
  ///
  /// In en, this message translates to:
  /// **'From the help bot: {question}. The answer didn\'t help them.'**
  String chatFromHelpBot(String question);

  /// No description provided for @chatIsClosed.
  ///
  /// In en, this message translates to:
  /// **'This chat is closed.'**
  String get chatIsClosed;

  /// No description provided for @chatAfterHelp.
  ///
  /// In en, this message translates to:
  /// **'You read \"{question}\". Tell us what is still wrong and an agent will reply here.'**
  String chatAfterHelp(String question);

  /// No description provided for @chatWriteQuestion.
  ///
  /// In en, this message translates to:
  /// **'Write your question. An agent will reply here.'**
  String get chatWriteQuestion;

  /// No description provided for @chatToday.
  ///
  /// In en, this message translates to:
  /// **'Today'**
  String get chatToday;

  /// No description provided for @chatYesterday.
  ///
  /// In en, this message translates to:
  /// **'Yesterday'**
  String get chatYesterday;

  /// No description provided for @chatSendPhoto.
  ///
  /// In en, this message translates to:
  /// **'Send photo'**
  String get chatSendPhoto;

  /// No description provided for @chatCaption.
  ///
  /// In en, this message translates to:
  /// **'Add a caption…'**
  String get chatCaption;

  /// No description provided for @chatSend.
  ///
  /// In en, this message translates to:
  /// **'Send'**
  String get chatSend;

  /// No description provided for @chatYou.
  ///
  /// In en, this message translates to:
  /// **'You: {text}'**
  String chatYou(String text);

  /// No description provided for @chatInternalNote.
  ///
  /// In en, this message translates to:
  /// **'Internal note'**
  String get chatInternalNote;

  /// No description provided for @chatInternalNoteBy.
  ///
  /// In en, this message translates to:
  /// **'Internal note · {name}'**
  String chatInternalNoteBy(String name);

  /// No description provided for @chatNotSent.
  ///
  /// In en, this message translates to:
  /// **'Not sent. Tap for options.'**
  String get chatNotSent;

  /// No description provided for @chatNotSentBecause.
  ///
  /// In en, this message translates to:
  /// **'Not sent: {reason}'**
  String chatNotSentBecause(String reason);

  /// No description provided for @chatPhoto.
  ///
  /// In en, this message translates to:
  /// **'Photo'**
  String get chatPhoto;

  /// No description provided for @chatLoadAgain.
  ///
  /// In en, this message translates to:
  /// **'Load again'**
  String get chatLoadAgain;

  /// No description provided for @chatPhotoNotLoaded.
  ///
  /// In en, this message translates to:
  /// **'Can\'t load this photo.'**
  String get chatPhotoNotLoaded;

  /// No description provided for @chatTickSending.
  ///
  /// In en, this message translates to:
  /// **'Sending'**
  String get chatTickSending;

  /// No description provided for @chatTickFailed.
  ///
  /// In en, this message translates to:
  /// **'Failed'**
  String get chatTickFailed;

  /// No description provided for @chatTickRead.
  ///
  /// In en, this message translates to:
  /// **'Read'**
  String get chatTickRead;

  /// No description provided for @chatTickDelivered.
  ///
  /// In en, this message translates to:
  /// **'Delivered'**
  String get chatTickDelivered;

  /// No description provided for @chatTickSent.
  ///
  /// In en, this message translates to:
  /// **'Sent'**
  String get chatTickSent;

  /// No description provided for @chatSendAPhoto.
  ///
  /// In en, this message translates to:
  /// **'Send a photo'**
  String get chatSendAPhoto;

  /// No description provided for @chatWriteNote.
  ///
  /// In en, this message translates to:
  /// **'Write an internal note…'**
  String get chatWriteNote;

  /// No description provided for @chatWriteMessage.
  ///
  /// In en, this message translates to:
  /// **'Write a message…'**
  String get chatWriteMessage;

  /// No description provided for @chatSaveNote.
  ///
  /// In en, this message translates to:
  /// **'Save note'**
  String get chatSaveNote;

  /// No description provided for @chatReply.
  ///
  /// In en, this message translates to:
  /// **'Reply'**
  String get chatReply;

  /// No description provided for @helpMainMenu.
  ///
  /// In en, this message translates to:
  /// **'Main menu'**
  String get helpMainMenu;

  /// No description provided for @helpYesThanks.
  ///
  /// In en, this message translates to:
  /// **'Yes, thanks'**
  String get helpYesThanks;

  /// No description provided for @helpNo.
  ///
  /// In en, this message translates to:
  /// **'No'**
  String get helpNo;

  /// No description provided for @helpAnotherQuestion.
  ///
  /// In en, this message translates to:
  /// **'Another question'**
  String get helpAnotherQuestion;

  /// No description provided for @helpTheCallCenter.
  ///
  /// In en, this message translates to:
  /// **'the Call Center'**
  String get helpTheCallCenter;

  /// No description provided for @helpSearch.
  ///
  /// In en, this message translates to:
  /// **'Search'**
  String get helpSearch;

  /// No description provided for @helpTypeQuestion.
  ///
  /// In en, this message translates to:
  /// **'Type your question…'**
  String get helpTypeQuestion;

  /// No description provided for @helpBackToAnswers.
  ///
  /// In en, this message translates to:
  /// **'Back to the answers'**
  String get helpBackToAnswers;

  /// No description provided for @helpWriteTo.
  ///
  /// In en, this message translates to:
  /// **'Write to {desk}'**
  String helpWriteTo(String desk);

  /// No description provided for @helpDone.
  ///
  /// In en, this message translates to:
  /// **'Done'**
  String get helpDone;

  /// No description provided for @helpOtherTopic.
  ///
  /// In en, this message translates to:
  /// **'Pick another topic'**
  String get helpOtherTopic;

  /// No description provided for @helpEscalate.
  ///
  /// In en, this message translates to:
  /// **'Sorry that didn\'t help. I\'ll connect you to {desk}. Tell them what\'s still wrong and an agent will reply.'**
  String helpEscalate(String desk);

  /// No description provided for @helpGlad.
  ///
  /// In en, this message translates to:
  /// **'Glad I could help. Anything else?'**
  String get helpGlad;

  /// No description provided for @helpDidItAnswer.
  ///
  /// In en, this message translates to:
  /// **'Did this answer your question?'**
  String get helpDidItAnswer;

  /// No description provided for @helpMightBe.
  ///
  /// In en, this message translates to:
  /// **'This might be what you need:'**
  String get helpMightBe;

  /// No description provided for @helpAnswersAgain.
  ///
  /// In en, this message translates to:
  /// **'Here are those answers again:'**
  String get helpAnswersAgain;

  /// No description provided for @helpNotFound.
  ///
  /// In en, this message translates to:
  /// **'I couldn\'t find that. Try other words, or look through a topic.'**
  String get helpNotFound;

  /// No description provided for @helpCommonQuestions.
  ///
  /// In en, this message translates to:
  /// **'Common questions about {topic}:'**
  String helpCommonQuestions(String topic);

  /// No description provided for @helpGreeting.
  ///
  /// In en, this message translates to:
  /// **'Hi {name}! What do you need help with? Pick a topic or type your question below.'**
  String helpGreeting(String name);

  /// No description provided for @helpNoTopics.
  ///
  /// In en, this message translates to:
  /// **'Hi {name}! There are no help topics for you yet.'**
  String helpNoTopics(String name);

  /// No description provided for @helpWhatElse.
  ///
  /// In en, this message translates to:
  /// **'What else can I help with?'**
  String get helpWhatElse;

  /// No description provided for @helpThere.
  ///
  /// In en, this message translates to:
  /// **'there'**
  String get helpThere;

  /// No description provided for @helpNotLoaded.
  ///
  /// In en, this message translates to:
  /// **'Couldn\'t load help.'**
  String get helpNotLoaded;

  /// No description provided for @helpYourChats.
  ///
  /// In en, this message translates to:
  /// **'Your chats'**
  String get helpYourChats;

  /// No description provided for @helpIntro.
  ///
  /// In en, this message translates to:
  /// **'Answers to common questions. A call center takes over when they don\'t help.'**
  String get helpIntro;

  /// No description provided for @helpStartOver.
  ///
  /// In en, this message translates to:
  /// **'Start over'**
  String get helpStartOver;

  /// No description provided for @helpBotName.
  ///
  /// In en, this message translates to:
  /// **'MIZAN Assistant'**
  String get helpBotName;

  /// No description provided for @helpTyping.
  ///
  /// In en, this message translates to:
  /// **'Typing'**
  String get helpTyping;

  /// No description provided for @raceScopeMyRole.
  ///
  /// In en, this message translates to:
  /// **'My Role'**
  String get raceScopeMyRole;

  /// No description provided for @raceScopeTopPerson.
  ///
  /// In en, this message translates to:
  /// **'Top Person'**
  String get raceScopeTopPerson;

  /// No description provided for @raceMetricPosition.
  ///
  /// In en, this message translates to:
  /// **'Position'**
  String get raceMetricPosition;

  /// No description provided for @raceMetricAcquisition.
  ///
  /// In en, this message translates to:
  /// **'Acquisition'**
  String get raceMetricAcquisition;

  /// No description provided for @raceMetricAverageBalance.
  ///
  /// In en, this message translates to:
  /// **'Average Balance'**
  String get raceMetricAverageBalance;

  /// No description provided for @raceMetricReward.
  ///
  /// In en, this message translates to:
  /// **'Reward'**
  String get raceMetricReward;

  /// No description provided for @raceYouToday.
  ///
  /// In en, this message translates to:
  /// **'Your position today'**
  String get raceYouToday;

  /// No description provided for @raceYouTodayAll.
  ///
  /// In en, this message translates to:
  /// **'Your position today (all roles)'**
  String get raceYouTodayAll;

  /// No description provided for @raceYouSeason.
  ///
  /// In en, this message translates to:
  /// **'Your season position'**
  String get raceYouSeason;

  /// No description provided for @raceYouSeasonAll.
  ///
  /// In en, this message translates to:
  /// **'Your season position (all roles)'**
  String get raceYouSeasonAll;

  /// No description provided for @raceToday.
  ///
  /// In en, this message translates to:
  /// **'Today'**
  String get raceToday;

  /// No description provided for @raceTopChampions.
  ///
  /// In en, this message translates to:
  /// **'Top Champions'**
  String get raceTopChampions;

  /// No description provided for @raceUpdated.
  ///
  /// In en, this message translates to:
  /// **'{date} · updated {time}'**
  String raceUpdated(String date, String time);

  /// No description provided for @raceNotRanked.
  ///
  /// In en, this message translates to:
  /// **'Not ranked yet'**
  String get raceNotRanked;

  /// No description provided for @raceRankOf.
  ///
  /// In en, this message translates to:
  /// **'#{rank} of {total}'**
  String raceRankOf(int rank, String total);

  /// No description provided for @raceYou.
  ///
  /// In en, this message translates to:
  /// **'You'**
  String get raceYou;

  /// No description provided for @raceLeadsBy.
  ///
  /// In en, this message translates to:
  /// **'{name} leads by {amount}'**
  String raceLeadsBy(String name, String amount);

  /// No description provided for @raceMonthlyTrend.
  ///
  /// In en, this message translates to:
  /// **'Monthly {metric} Trend'**
  String raceMonthlyTrend(String metric);

  /// No description provided for @raceTop3AndYou.
  ///
  /// In en, this message translates to:
  /// **'Top 3 + you · {unit}'**
  String raceTop3AndYou(String unit);

  /// No description provided for @raceUnitTrillion.
  ///
  /// In en, this message translates to:
  /// **'in trillion Rupiah'**
  String get raceUnitTrillion;

  /// No description provided for @raceUnitBillion.
  ///
  /// In en, this message translates to:
  /// **'in billion Rupiah'**
  String get raceUnitBillion;

  /// No description provided for @raceUnitMillion.
  ///
  /// In en, this message translates to:
  /// **'in million Rupiah'**
  String get raceUnitMillion;

  /// No description provided for @raceUnitThousand.
  ///
  /// In en, this message translates to:
  /// **'in thousand Rupiah'**
  String get raceUnitThousand;

  /// No description provided for @raceUnitRupiah.
  ///
  /// In en, this message translates to:
  /// **'in Rupiah'**
  String get raceUnitRupiah;

  /// No description provided for @raceNotLoaded.
  ///
  /// In en, this message translates to:
  /// **'Couldn\'t load the race data.'**
  String get raceNotLoaded;

  /// No description provided for @racePlaceNotOpened.
  ///
  /// In en, this message translates to:
  /// **'Couldn\'t open {name}\'s place.'**
  String racePlaceNotOpened(String name);

  /// No description provided for @raceSeeRanking.
  ///
  /// In en, this message translates to:
  /// **'See the ranking'**
  String get raceSeeRanking;

  /// No description provided for @raceBackToTop.
  ///
  /// In en, this message translates to:
  /// **'Back to top'**
  String get raceBackToTop;

  /// No description provided for @raceNoData.
  ///
  /// In en, this message translates to:
  /// **'No race data yet.\nUpload the reports on the admin Race Data page.'**
  String get raceNoData;

  /// No description provided for @racePodium.
  ///
  /// In en, this message translates to:
  /// **'Today\'s Podium'**
  String get racePodium;

  /// No description provided for @raceSeason.
  ///
  /// In en, this message translates to:
  /// **'Season {year}'**
  String raceSeason(int year);

  /// No description provided for @racePeople.
  ///
  /// In en, this message translates to:
  /// **'{scope} · {count} people'**
  String racePeople(String scope, int count);

  /// No description provided for @raceRankBy.
  ///
  /// In en, this message translates to:
  /// **'Rank by'**
  String get raceRankBy;

  /// No description provided for @raceFindSales.
  ///
  /// In en, this message translates to:
  /// **'Find sales'**
  String get raceFindSales;

  /// No description provided for @raceIntroLabel.
  ///
  /// In en, this message translates to:
  /// **'Top Champions intro. Tap to skip.'**
  String get raceIntroLabel;

  /// No description provided for @raceTapToSkip.
  ///
  /// In en, this message translates to:
  /// **'Tap to skip'**
  String get raceTapToSkip;

  /// No description provided for @raceSearchHint.
  ///
  /// In en, this message translates to:
  /// **'Name or sales code'**
  String get raceSearchHint;

  /// No description provided for @raceSearchFailed.
  ///
  /// In en, this message translates to:
  /// **'Couldn\'t search right now.'**
  String get raceSearchFailed;

  /// No description provided for @raceSearchPrompt.
  ///
  /// In en, this message translates to:
  /// **'Type a name or sales code.'**
  String get raceSearchPrompt;

  /// No description provided for @raceSearchNone.
  ///
  /// In en, this message translates to:
  /// **'Nobody found in this ranking.'**
  String get raceSearchNone;

  /// No description provided for @raceYouName.
  ///
  /// In en, this message translates to:
  /// **'You ({name})'**
  String raceYouName(String name);

  /// No description provided for @prayerImsak.
  ///
  /// In en, this message translates to:
  /// **'Imsak'**
  String get prayerImsak;

  /// No description provided for @prayerFajr.
  ///
  /// In en, this message translates to:
  /// **'Fajr'**
  String get prayerFajr;

  /// No description provided for @prayerSunrise.
  ///
  /// In en, this message translates to:
  /// **'Sunrise'**
  String get prayerSunrise;

  /// No description provided for @prayerDhuha.
  ///
  /// In en, this message translates to:
  /// **'Dhuha'**
  String get prayerDhuha;

  /// No description provided for @prayerDhuhr.
  ///
  /// In en, this message translates to:
  /// **'Dhuhr'**
  String get prayerDhuhr;

  /// No description provided for @prayerAsr.
  ///
  /// In en, this message translates to:
  /// **'Asr'**
  String get prayerAsr;

  /// No description provided for @prayerMaghrib.
  ///
  /// In en, this message translates to:
  /// **'Maghrib'**
  String get prayerMaghrib;

  /// No description provided for @prayerIsha.
  ///
  /// In en, this message translates to:
  /// **'Isha'**
  String get prayerIsha;

  /// No description provided for @prayerItsTime.
  ///
  /// In en, this message translates to:
  /// **'It\'s time for {prayer} · {city}'**
  String prayerItsTime(String prayer, String city);

  /// No description provided for @prayerTimesLabel.
  ///
  /// In en, this message translates to:
  /// **'PRAYER TIMES'**
  String get prayerTimesLabel;

  /// No description provided for @prayerNextLabel.
  ///
  /// In en, this message translates to:
  /// **'NEXT PRAYER'**
  String get prayerNextLabel;

  /// No description provided for @prayerNow.
  ///
  /// In en, this message translates to:
  /// **'now'**
  String get prayerNow;

  /// No description provided for @prayerInHours.
  ///
  /// In en, this message translates to:
  /// **'in {h}h {m}m'**
  String prayerInHours(int h, int m);

  /// No description provided for @prayerInMinutes.
  ///
  /// In en, this message translates to:
  /// **'in {m}m'**
  String prayerInMinutes(int m);

  /// No description provided for @prayerInSeconds.
  ///
  /// In en, this message translates to:
  /// **'in {m}m {s}s'**
  String prayerInSeconds(int m, String s);

  /// No description provided for @prayerFindingLocation.
  ///
  /// In en, this message translates to:
  /// **'Finding your location…'**
  String get prayerFindingLocation;

  /// No description provided for @prayerTapChooseCity.
  ///
  /// In en, this message translates to:
  /// **'Tap to choose your city'**
  String get prayerTapChooseCity;

  /// No description provided for @prayerLoading.
  ///
  /// In en, this message translates to:
  /// **'Loading prayer times…'**
  String get prayerLoading;

  /// No description provided for @prayerNotLoaded.
  ///
  /// In en, this message translates to:
  /// **'Couldn\'t load times. Tap to retry.'**
  String get prayerNotLoaded;

  /// No description provided for @prayerChooseYourCity.
  ///
  /// In en, this message translates to:
  /// **'Choose your city'**
  String get prayerChooseYourCity;

  /// No description provided for @prayerSearchCity.
  ///
  /// In en, this message translates to:
  /// **'Search city or regency'**
  String get prayerSearchCity;

  /// No description provided for @prayerChooseCity.
  ///
  /// In en, this message translates to:
  /// **'Choose city'**
  String get prayerChooseCity;

  /// No description provided for @prayerSemantics.
  ///
  /// In en, this message translates to:
  /// **'Prayer times, {location}. {next}, {countdown}. Tap to change city.'**
  String prayerSemantics(String location, String next, String countdown);

  /// A spot the phone couldn't name, on the prayer card
  ///
  /// In en, this message translates to:
  /// **'Your location'**
  String get prayerYourLocation;

  /// Title of the prayer time source sheet, and label of the info button on the prayer card
  ///
  /// In en, this message translates to:
  /// **'Where the times come from'**
  String get prayerSourceTitle;

  /// No description provided for @prayerSourceKemenag.
  ///
  /// In en, this message translates to:
  /// **'Official Kemenag RI times'**
  String get prayerSourceKemenag;

  /// No description provided for @prayerSourceKemenagBody.
  ///
  /// In en, this message translates to:
  /// **'For {city}, from the Kemenag list of cities (via myquran.com). The city follows your location and changes when you move more than 30 km.'**
  String prayerSourceKemenagBody(String city);

  /// No description provided for @prayerSourceManualBody.
  ///
  /// In en, this message translates to:
  /// **'For {city}, the city you picked. When you move more than 30 km away, the times follow your location again.'**
  String prayerSourceManualBody(String city);

  /// No description provided for @prayerSourceCalculated.
  ///
  /// In en, this message translates to:
  /// **'Calculated from your location'**
  String get prayerSourceCalculated;

  /// No description provided for @prayerSourceCalculatedBody.
  ///
  /// In en, this message translates to:
  /// **'{place} didn\'t match a city in the Kemenag list, so the times are calculated from your GPS coordinates with Kemenag\'s criteria (Fajr at 20°, Isha at 18°). They can be about a minute off the official times.'**
  String prayerSourceCalculatedBody(String place);

  /// No description provided for @prayerChangeCity.
  ///
  /// In en, this message translates to:
  /// **'Change city'**
  String get prayerChangeCity;

  /// No description provided for @prayerChooseKemenagCity.
  ///
  /// In en, this message translates to:
  /// **'Pick a Kemenag city'**
  String get prayerChooseKemenagCity;

  /// Goes back from a hand-picked city to the phone's location
  ///
  /// In en, this message translates to:
  /// **'Follow my location'**
  String get prayerFollowLocation;

  /// No description provided for @prayerLocationUnavailable.
  ///
  /// In en, this message translates to:
  /// **'Location unavailable. Turn on location and allow MIZAN to use it.'**
  String get prayerLocationUnavailable;

  /// No description provided for @inboxNotLoaded.
  ///
  /// In en, this message translates to:
  /// **'Couldn\'t load your notifications.'**
  String get inboxNotLoaded;

  /// No description provided for @inboxMarkAllRead.
  ///
  /// In en, this message translates to:
  /// **'Mark all read'**
  String get inboxMarkAllRead;

  /// No description provided for @inboxEmpty.
  ///
  /// In en, this message translates to:
  /// **'No notifications yet.\nReminders and news from your admin show up here.'**
  String get inboxEmpty;

  /// No description provided for @loginRamadan.
  ///
  /// In en, this message translates to:
  /// **'Ramadan\nMubarak.'**
  String get loginRamadan;

  /// No description provided for @loginRamadanMessage.
  ///
  /// In en, this message translates to:
  /// **'Wishing you a blessed fast.'**
  String get loginRamadanMessage;

  /// No description provided for @loginNyepi.
  ///
  /// In en, this message translates to:
  /// **'Happy\nNyepi.'**
  String get loginNyepi;

  /// No description provided for @loginNyepiMessage.
  ///
  /// In en, this message translates to:
  /// **'Saka New Year {year}. Peace for all.'**
  String loginNyepiMessage(int year);

  /// No description provided for @loginImlek.
  ///
  /// In en, this message translates to:
  /// **'Gong Xi\nFa Cai.'**
  String get loginImlek;

  /// No description provided for @loginImlekMessage.
  ///
  /// In en, this message translates to:
  /// **'Wishing you a more successful year.'**
  String get loginImlekMessage;

  /// No description provided for @loginImlekLabel.
  ///
  /// In en, this message translates to:
  /// **'LUNAR NEW YEAR'**
  String get loginImlekLabel;

  /// No description provided for @loginChineseYear.
  ///
  /// In en, this message translates to:
  /// **'{element} {animal}'**
  String loginChineseYear(String animal, String element);

  /// No description provided for @zodiacRat.
  ///
  /// In en, this message translates to:
  /// **'Rat'**
  String get zodiacRat;

  /// No description provided for @zodiacOx.
  ///
  /// In en, this message translates to:
  /// **'Ox'**
  String get zodiacOx;

  /// No description provided for @zodiacTiger.
  ///
  /// In en, this message translates to:
  /// **'Tiger'**
  String get zodiacTiger;

  /// No description provided for @zodiacRabbit.
  ///
  /// In en, this message translates to:
  /// **'Rabbit'**
  String get zodiacRabbit;

  /// No description provided for @zodiacDragon.
  ///
  /// In en, this message translates to:
  /// **'Dragon'**
  String get zodiacDragon;

  /// No description provided for @zodiacSnake.
  ///
  /// In en, this message translates to:
  /// **'Snake'**
  String get zodiacSnake;

  /// No description provided for @zodiacHorse.
  ///
  /// In en, this message translates to:
  /// **'Horse'**
  String get zodiacHorse;

  /// No description provided for @zodiacGoat.
  ///
  /// In en, this message translates to:
  /// **'Goat'**
  String get zodiacGoat;

  /// No description provided for @zodiacMonkey.
  ///
  /// In en, this message translates to:
  /// **'Monkey'**
  String get zodiacMonkey;

  /// No description provided for @zodiacRooster.
  ///
  /// In en, this message translates to:
  /// **'Rooster'**
  String get zodiacRooster;

  /// No description provided for @zodiacDog.
  ///
  /// In en, this message translates to:
  /// **'Dog'**
  String get zodiacDog;

  /// No description provided for @zodiacPig.
  ///
  /// In en, this message translates to:
  /// **'Pig'**
  String get zodiacPig;

  /// No description provided for @elementWood.
  ///
  /// In en, this message translates to:
  /// **'Wood'**
  String get elementWood;

  /// No description provided for @elementFire.
  ///
  /// In en, this message translates to:
  /// **'Fire'**
  String get elementFire;

  /// No description provided for @elementEarth.
  ///
  /// In en, this message translates to:
  /// **'Earth'**
  String get elementEarth;

  /// No description provided for @elementMetal.
  ///
  /// In en, this message translates to:
  /// **'Metal'**
  String get elementMetal;

  /// No description provided for @elementWater.
  ///
  /// In en, this message translates to:
  /// **'Water'**
  String get elementWater;

  /// No description provided for @rupiahThousand.
  ///
  /// In en, this message translates to:
  /// **'K'**
  String get rupiahThousand;

  /// No description provided for @rupiahMillion.
  ///
  /// In en, this message translates to:
  /// **'M'**
  String get rupiahMillion;

  /// No description provided for @rupiahBillion.
  ///
  /// In en, this message translates to:
  /// **'B'**
  String get rupiahBillion;

  /// No description provided for @rupiahTrillion.
  ///
  /// In en, this message translates to:
  /// **'T'**
  String get rupiahTrillion;

  /// No description provided for @decimalSeparator.
  ///
  /// In en, this message translates to:
  /// **'.'**
  String get decimalSeparator;

  /// No description provided for @profileTutorial.
  ///
  /// In en, this message translates to:
  /// **'Tutorial'**
  String get profileTutorial;

  /// No description provided for @profileArrangeHome.
  ///
  /// In en, this message translates to:
  /// **'Arrange Home'**
  String get profileArrangeHome;

  /// No description provided for @homePartsHint.
  ///
  /// In en, this message translates to:
  /// **'Drag to change the order. Switch off what you don\'t need.'**
  String get homePartsHint;

  /// No description provided for @homePartsPrayer.
  ///
  /// In en, this message translates to:
  /// **'Prayer times'**
  String get homePartsPrayer;

  /// No description provided for @homePartsCampaigns.
  ///
  /// In en, this message translates to:
  /// **'Campaign banners'**
  String get homePartsCampaigns;

  /// No description provided for @homePartsReset.
  ///
  /// In en, this message translates to:
  /// **'Reset'**
  String get homePartsReset;

  /// No description provided for @homePartsSaveFailed.
  ///
  /// In en, this message translates to:
  /// **'Couldn\'t save. Please try again.'**
  String get homePartsSaveFailed;

  /// No description provided for @homePartsDrag.
  ///
  /// In en, this message translates to:
  /// **'Drag to move {part}'**
  String homePartsDrag(String part);

  /// No description provided for @tutorialSkip.
  ///
  /// In en, this message translates to:
  /// **'Skip'**
  String get tutorialSkip;

  /// No description provided for @tutorialNext.
  ///
  /// In en, this message translates to:
  /// **'Next'**
  String get tutorialNext;

  /// No description provided for @tutorialDone.
  ///
  /// In en, this message translates to:
  /// **'Got it'**
  String get tutorialDone;

  /// No description provided for @tutorialStep.
  ///
  /// In en, this message translates to:
  /// **'{step} of {total}'**
  String tutorialStep(int step, int total);

  /// No description provided for @tutorialPrayerTitle.
  ///
  /// In en, this message translates to:
  /// **'Prayer times'**
  String get tutorialPrayerTitle;

  /// No description provided for @tutorialPrayerBody.
  ///
  /// In en, this message translates to:
  /// **'Counts down to the next prayer in your city. Tap the card to change the city.'**
  String get tutorialPrayerBody;

  /// No description provided for @tutorialPrayerAdzan.
  ///
  /// In en, this message translates to:
  /// **'The adzan plays at each of the five prayers, even with the app closed. Turn it off any time in My Profile.'**
  String get tutorialPrayerAdzan;

  /// No description provided for @tutorialRaceTitle.
  ///
  /// In en, this message translates to:
  /// **'Your race today'**
  String get tutorialRaceTitle;

  /// No description provided for @tutorialRaceBody.
  ///
  /// In en, this message translates to:
  /// **'Your rank and Rupiah volume in your role today, and who is leading. Tap to open the full Race.'**
  String get tutorialRaceBody;

  /// No description provided for @tutorialHelpTitle.
  ///
  /// In en, this message translates to:
  /// **'Need help?'**
  String get tutorialHelpTitle;

  /// No description provided for @tutorialHelpBody.
  ///
  /// In en, this message translates to:
  /// **'Ask the MIZAN assistant anything, or go on to the Call Center. You can see this tutorial again in My Profile.'**
  String get tutorialHelpBody;

  /// No description provided for @privacyTitle.
  ///
  /// In en, this message translates to:
  /// **'Privacy Policy'**
  String get privacyTitle;

  /// No description provided for @privacyUpdated.
  ///
  /// In en, this message translates to:
  /// **'Last updated {date}'**
  String privacyUpdated(String date);

  /// No description provided for @privacyNotLoaded.
  ///
  /// In en, this message translates to:
  /// **'Couldn\'t load the privacy policy.'**
  String get privacyNotLoaded;

  /// No description provided for @tutorialChooseBody.
  ///
  /// In en, this message translates to:
  /// **'Start from the beginning, or pick one feature.'**
  String get tutorialChooseBody;

  /// No description provided for @tutorialFromStart.
  ///
  /// In en, this message translates to:
  /// **'From the start'**
  String get tutorialFromStart;

  /// No description provided for @tutorialFromStartBody.
  ///
  /// In en, this message translates to:
  /// **'Home, Race, then My Profile'**
  String get tutorialFromStartBody;

  /// No description provided for @tutorialHomeBody.
  ///
  /// In en, this message translates to:
  /// **'Prayer times, your race today and help'**
  String get tutorialHomeBody;

  /// No description provided for @tutorialRaceSectionBody.
  ///
  /// In en, this message translates to:
  /// **'Rankings, the podium and search'**
  String get tutorialRaceSectionBody;

  /// No description provided for @tutorialProfileSectionBody.
  ///
  /// In en, this message translates to:
  /// **'Your photo, RM Workstation and settings'**
  String get tutorialProfileSectionBody;

  /// No description provided for @tutorialRaceControlsTitle.
  ///
  /// In en, this message translates to:
  /// **'Set up your Race'**
  String get tutorialRaceControlsTitle;

  /// No description provided for @tutorialRaceControlsBody.
  ///
  /// In en, this message translates to:
  /// **'Pick who to compare, switch between Today and Season, and change the order with Rank by.'**
  String get tutorialRaceControlsBody;

  /// No description provided for @tutorialRacePodiumTitle.
  ///
  /// In en, this message translates to:
  /// **'Top 3 Podium'**
  String get tutorialRacePodiumTitle;

  /// No description provided for @tutorialRacePodiumBody.
  ///
  /// In en, this message translates to:
  /// **'Today\'s top three with their Rupiah volume. Under Season, this becomes the trend for each month.'**
  String get tutorialRacePodiumBody;

  /// No description provided for @tutorialRaceSearchTitle.
  ///
  /// In en, this message translates to:
  /// **'Find anyone'**
  String get tutorialRaceSearchTitle;

  /// No description provided for @tutorialRaceSearchBody.
  ///
  /// In en, this message translates to:
  /// **'Tap to search for a name and jump straight to their row in the ranking.'**
  String get tutorialRaceSearchBody;

  /// No description provided for @tutorialProfileCardTitle.
  ///
  /// In en, this message translates to:
  /// **'Your profile'**
  String get tutorialProfileCardTitle;

  /// No description provided for @tutorialProfileCardBody.
  ///
  /// In en, this message translates to:
  /// **'Tap your photo to see it, or the camera to change it.'**
  String get tutorialProfileCardBody;

  /// No description provided for @tutorialWorkstationTitle.
  ///
  /// In en, this message translates to:
  /// **'RM Workstation'**
  String get tutorialWorkstationTitle;

  /// No description provided for @tutorialWorkstationBody.
  ///
  /// In en, this message translates to:
  /// **'Your month-end balance and rank over the last 12 months. Tap a month on the chart to see its value.'**
  String get tutorialWorkstationBody;

  /// No description provided for @tutorialSettingsTitle.
  ///
  /// In en, this message translates to:
  /// **'Settings'**
  String get tutorialSettingsTitle;

  /// No description provided for @tutorialSettingsBody.
  ///
  /// In en, this message translates to:
  /// **'Change your religion, language and adzan. Help, Tutorial and Privacy Policy are here too.'**
  String get tutorialSettingsBody;
}

class _AppLocalizationsDelegate
    extends LocalizationsDelegate<AppLocalizations> {
  const _AppLocalizationsDelegate();

  @override
  Future<AppLocalizations> load(Locale locale) {
    return SynchronousFuture<AppLocalizations>(lookupAppLocalizations(locale));
  }

  @override
  bool isSupported(Locale locale) =>
      <String>['en', 'id'].contains(locale.languageCode);

  @override
  bool shouldReload(_AppLocalizationsDelegate old) => false;
}

AppLocalizations lookupAppLocalizations(Locale locale) {
  // Lookup logic when only language code is specified.
  switch (locale.languageCode) {
    case 'en':
      return AppLocalizationsEn();
    case 'id':
      return AppLocalizationsId();
  }

  throw FlutterError(
    'AppLocalizations.delegate failed to load unsupported locale "$locale". This is likely '
    'an issue with the localizations generation tool. Please file an issue '
    'on GitHub with a reproducible sample app and the gen-l10n configuration '
    'that was used.',
  );
}
