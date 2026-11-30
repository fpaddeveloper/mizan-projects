// Made by tool/gen_app_texts.dart from AppLocalizations. Do not edit.
// ignore_for_file: type=lint

import '../../l10n/generated/app_localizations.dart';
import 'message_format.dart';

/// The app's texts with the ones set in the admin over them.
class AppTextsOverlay extends AppLocalizations {
  AppTextsOverlay(this._base, this._texts, super.locale);

  final AppLocalizations _base;
  final Map<String, String> _texts;

  /// The admin's text of [key] filled with [args]; null without one, or when
  /// it can't be read, so the app's own is used.
  String? _fill(String key, Map<String, Object> args) {
    final text = _texts[key];
    if (text == null) return null;
    try {
      return formatMessage(text, args, localeName);
    } on FormatException {
      return null;
    }
  }

  @override
  String get languageName => _texts['languageName'] ?? _base.languageName;

  @override
  String get languageTitle => _texts['languageTitle'] ?? _base.languageTitle;

  @override
  String get languageFollowDevice =>
      _texts['languageFollowDevice'] ?? _base.languageFollowDevice;

  @override
  String get commonCancel => _texts['commonCancel'] ?? _base.commonCancel;

  @override
  String get commonTryAgain => _texts['commonTryAgain'] ?? _base.commonTryAgain;

  @override
  String get commonNotNow => _texts['commonNotNow'] ?? _base.commonNotNow;

  @override
  String get commonLater => _texts['commonLater'] ?? _base.commonLater;

  @override
  String get commonSignOut => _texts['commonSignOut'] ?? _base.commonSignOut;

  @override
  String get navHome => _texts['navHome'] ?? _base.navHome;

  @override
  String get navDashboard => _texts['navDashboard'] ?? _base.navDashboard;

  @override
  String get navRace => _texts['navRace'] ?? _base.navRace;

  @override
  String get navCallCenter => _texts['navCallCenter'] ?? _base.navCallCenter;

  @override
  String get navProfile => _texts['navProfile'] ?? _base.navProfile;

  @override
  String navBadgeNew(String label, int count) =>
      _fill('navBadgeNew', {'label': label, 'count': count}) ??
      _base.navBadgeNew(label, count);

  @override
  String get biometricFaceUnlock =>
      _texts['biometricFaceUnlock'] ?? _base.biometricFaceUnlock;

  @override
  String get biometricFingerprint =>
      _texts['biometricFingerprint'] ?? _base.biometricFingerprint;

  @override
  String get biometricOther => _texts['biometricOther'] ?? _base.biometricOther;

  @override
  String get biometricReason =>
      _texts['biometricReason'] ?? _base.biometricReason;

  @override
  String biometricOfferTitle(String method) =>
      _fill('biometricOfferTitle', {'method': method}) ??
      _base.biometricOfferTitle(method);

  @override
  String biometricOfferBody(String method) =>
      _fill('biometricOfferBody', {'method': method}) ??
      _base.biometricOfferBody(method);

  @override
  String biometricUse(String method) =>
      _fill('biometricUse', {'method': method}) ?? _base.biometricUse(method);

  @override
  String get loginNeedHelp => _texts['loginNeedHelp'] ?? _base.loginNeedHelp;

  @override
  String get loginWelcomeBack =>
      _texts['loginWelcomeBack'] ?? _base.loginWelcomeBack;

  @override
  String loginWelcomeBackName(String name) =>
      _fill('loginWelcomeBackName', {'name': name}) ??
      _base.loginWelcomeBackName(name);

  @override
  String loginTapToUseBiometric(String method) =>
      _fill('loginTapToUseBiometric', {'method': method}) ??
      _base.loginTapToUseBiometric(method);

  @override
  String loginWithBiometric(String method) =>
      _fill('loginWithBiometric', {'method': method}) ??
      _base.loginWithBiometric(method);

  @override
  String get loginUsePassword =>
      _texts['loginUsePassword'] ?? _base.loginUsePassword;

  @override
  String get loginOtherWay => _texts['loginOtherWay'] ?? _base.loginOtherWay;

  @override
  String get loginUsername => _texts['loginUsername'] ?? _base.loginUsername;

  @override
  String get loginUsernameHint =>
      _texts['loginUsernameHint'] ?? _base.loginUsernameHint;

  @override
  String get loginUsernameMissing =>
      _texts['loginUsernameMissing'] ?? _base.loginUsernameMissing;

  @override
  String get loginPassword => _texts['loginPassword'] ?? _base.loginPassword;

  @override
  String get loginPasswordHint =>
      _texts['loginPasswordHint'] ?? _base.loginPasswordHint;

  @override
  String get loginPasswordMissing =>
      _texts['loginPasswordMissing'] ?? _base.loginPasswordMissing;

  @override
  String get loginShowPassword =>
      _texts['loginShowPassword'] ?? _base.loginShowPassword;

  @override
  String get loginHidePassword =>
      _texts['loginHidePassword'] ?? _base.loginHidePassword;

  @override
  String get loginButton => _texts['loginButton'] ?? _base.loginButton;

  @override
  String loginContinueWith(String provider) =>
      _fill('loginContinueWith', {'provider': provider}) ??
      _base.loginContinueWith(provider);

  @override
  String loginSheetTitle(String provider) =>
      _fill('loginSheetTitle', {'provider': provider}) ??
      _base.loginSheetTitle(provider);

  @override
  String get loginWithPassword =>
      _texts['loginWithPassword'] ?? _base.loginWithPassword;

  @override
  String loginWithPortal(String provider) =>
      _fill('loginWithPortal', {'provider': provider}) ??
      _base.loginWithPortal(provider);

  @override
  String get loginToday => _texts['loginToday'] ?? _base.loginToday;

  @override
  String get loginHijri => _texts['loginHijri'] ?? _base.loginHijri;

  @override
  String get loginMorning => _texts['loginMorning'] ?? _base.loginMorning;

  @override
  String get loginAfternoon => _texts['loginAfternoon'] ?? _base.loginAfternoon;

  @override
  String get loginDusk => _texts['loginDusk'] ?? _base.loginDusk;

  @override
  String get loginNight => _texts['loginNight'] ?? _base.loginNight;

  @override
  String get loginHello => _texts['loginHello'] ?? _base.loginHello;

  @override
  String get loginMorningMonday =>
      _texts['loginMorningMonday'] ?? _base.loginMorningMonday;

  @override
  String get loginMorningMessage =>
      _texts['loginMorningMessage'] ?? _base.loginMorningMessage;

  @override
  String get loginNoonMessage =>
      _texts['loginNoonMessage'] ?? _base.loginNoonMessage;

  @override
  String get loginDuskMessage =>
      _texts['loginDuskMessage'] ?? _base.loginDuskMessage;

  @override
  String get loginNightMessage =>
      _texts['loginNightMessage'] ?? _base.loginNightMessage;

  @override
  String get loginPlainMessage =>
      _texts['loginPlainMessage'] ?? _base.loginPlainMessage;

  @override
  String get loginBannerRamadan =>
      _texts['loginBannerRamadan'] ?? _base.loginBannerRamadan;

  @override
  String get loginBannerRace =>
      _texts['loginBannerRace'] ?? _base.loginBannerRace;

  @override
  String get loginBannerDashboard =>
      _texts['loginBannerDashboard'] ?? _base.loginBannerDashboard;

  @override
  String get loginBannerChat =>
      _texts['loginBannerChat'] ?? _base.loginBannerChat;

  @override
  String get authWrongPassword =>
      _texts['authWrongPassword'] ?? _base.authWrongPassword;

  @override
  String get authPasswordLoginOff =>
      _texts['authPasswordLoginOff'] ?? _base.authPasswordLoginOff;

  @override
  String get authNotRegistered =>
      _texts['authNotRegistered'] ?? _base.authNotRegistered;

  @override
  String authFailed(int status) =>
      _fill('authFailed', {'status': status}) ?? _base.authFailed(status);

  @override
  String get authWrongNip => _texts['authWrongNip'] ?? _base.authWrongNip;

  @override
  String get authWrongCode => _texts['authWrongCode'] ?? _base.authWrongCode;

  @override
  String get authBankLocked => _texts['authBankLocked'] ?? _base.authBankLocked;

  @override
  String get authBankNoAccess =>
      _texts['authBankNoAccess'] ?? _base.authBankNoAccess;

  @override
  String get authNotEmployee =>
      _texts['authNotEmployee'] ?? _base.authNotEmployee;

  @override
  String get authDeactivated =>
      _texts['authDeactivated'] ?? _base.authDeactivated;

  @override
  String get authBankUnavailable =>
      _texts['authBankUnavailable'] ?? _base.authBankUnavailable;

  @override
  String get loginNip => _texts['loginNip'] ?? _base.loginNip;

  @override
  String get loginNipHint => _texts['loginNipHint'] ?? _base.loginNipHint;

  @override
  String get loginNipMissing =>
      _texts['loginNipMissing'] ?? _base.loginNipMissing;

  @override
  String get loginCode => _texts['loginCode'] ?? _base.loginCode;

  @override
  String get loginCodeHint => _texts['loginCodeHint'] ?? _base.loginCodeHint;

  @override
  String get loginCodeMissing =>
      _texts['loginCodeMissing'] ?? _base.loginCodeMissing;

  @override
  String get authUseAccount => _texts['authUseAccount'] ?? _base.authUseAccount;

  @override
  String get loginNipOrUsername =>
      _texts['loginNipOrUsername'] ?? _base.loginNipOrUsername;

  @override
  String get loginNipOrUsernameHint =>
      _texts['loginNipOrUsernameHint'] ?? _base.loginNipOrUsernameHint;

  @override
  String get loginNipOrUsernameMissing =>
      _texts['loginNipOrUsernameMissing'] ?? _base.loginNipOrUsernameMissing;

  @override
  String authServerUnreachable(String url) =>
      _fill('authServerUnreachable', {'url': url}) ??
      _base.authServerUnreachable(url);

  @override
  String get authPageNotOpened =>
      _texts['authPageNotOpened'] ?? _base.authPageNotOpened;

  @override
  String get authNotVerified =>
      _texts['authNotVerified'] ?? _base.authNotVerified;

  @override
  String get authSessionEnded =>
      _texts['authSessionEnded'] ?? _base.authSessionEnded;

  @override
  String get signupWaitingTitle =>
      _texts['signupWaitingTitle'] ?? _base.signupWaitingTitle;

  @override
  String get signupTitle => _texts['signupTitle'] ?? _base.signupTitle;

  @override
  String get signupThanks => _texts['signupThanks'] ?? _base.signupThanks;

  @override
  String signupThanksName(String name) =>
      _fill('signupThanksName', {'name': name}) ?? _base.signupThanksName(name);

  @override
  String get signupWaitingMatched =>
      _texts['signupWaitingMatched'] ?? _base.signupWaitingMatched;

  @override
  String get signupWaitingSent =>
      _texts['signupWaitingSent'] ?? _base.signupWaitingSent;

  @override
  String get signupCheckAgain =>
      _texts['signupCheckAgain'] ?? _base.signupCheckAgain;

  @override
  String get signupEdit => _texts['signupEdit'] ?? _base.signupEdit;

  @override
  String get signupFormNotLoaded =>
      _texts['signupFormNotLoaded'] ?? _base.signupFormNotLoaded;

  @override
  String get signupBranch => _texts['signupBranch'] ?? _base.signupBranch;

  @override
  String get signupBranchSearch =>
      _texts['signupBranchSearch'] ?? _base.signupBranchSearch;

  @override
  String get signupBranchHelp =>
      _texts['signupBranchHelp'] ?? _base.signupBranchHelp;

  @override
  String get signupChoose => _texts['signupChoose'] ?? _base.signupChoose;

  @override
  String get signupNameMissing =>
      _texts['signupNameMissing'] ?? _base.signupNameMissing;

  @override
  String get signupBranchMissing =>
      _texts['signupBranchMissing'] ?? _base.signupBranchMissing;

  @override
  String get signupOffline => _texts['signupOffline'] ?? _base.signupOffline;

  @override
  String signupNotSent(int status) =>
      _fill('signupNotSent', {'status': status}) ?? _base.signupNotSent(status);

  @override
  String get signupRejected => _texts['signupRejected'] ?? _base.signupRejected;

  @override
  String get signupRejectedFix =>
      _texts['signupRejectedFix'] ?? _base.signupRejectedFix;

  @override
  String get signupIntro => _texts['signupIntro'] ?? _base.signupIntro;

  @override
  String get signupNip => _texts['signupNip'] ?? _base.signupNip;

  @override
  String get signupNipHelp => _texts['signupNipHelp'] ?? _base.signupNipHelp;

  @override
  String get signupFullName => _texts['signupFullName'] ?? _base.signupFullName;

  @override
  String get signupJobTitle => _texts['signupJobTitle'] ?? _base.signupJobTitle;

  @override
  String get signupJobTitleHelp =>
      _texts['signupJobTitleHelp'] ?? _base.signupJobTitleHelp;

  @override
  String get signupSalesCode =>
      _texts['signupSalesCode'] ?? _base.signupSalesCode;

  @override
  String get signupSalesCodeHelp =>
      _texts['signupSalesCodeHelp'] ?? _base.signupSalesCodeHelp;

  @override
  String get signupSend => _texts['signupSend'] ?? _base.signupSend;

  @override
  String get lockUpdateTitle =>
      _texts['lockUpdateTitle'] ?? _base.lockUpdateTitle;

  @override
  String get lockMaintenanceTitle =>
      _texts['lockMaintenanceTitle'] ?? _base.lockMaintenanceTitle;

  @override
  String get lockUpdateMessage =>
      _texts['lockUpdateMessage'] ?? _base.lockUpdateMessage;

  @override
  String get lockMaintenanceMessage =>
      _texts['lockMaintenanceMessage'] ?? _base.lockMaintenanceMessage;

  @override
  String get lockMaintenanceHeadline =>
      _texts['lockMaintenanceHeadline'] ?? _base.lockMaintenanceHeadline;

  @override
  String get lockUpdateHeadline =>
      _texts['lockUpdateHeadline'] ?? _base.lockUpdateHeadline;

  @override
  String get lockBackAroundLabel =>
      _texts['lockBackAroundLabel'] ?? _base.lockBackAroundLabel;

  @override
  String get lockYourVersion =>
      _texts['lockYourVersion'] ?? _base.lockYourVersion;

  @override
  String get lockNeededVersion =>
      _texts['lockNeededVersion'] ?? _base.lockNeededVersion;

  @override
  String lockNeededValue(String version) =>
      _fill('lockNeededValue', {'version': version}) ??
      _base.lockNeededValue(version);

  @override
  String get lockOlderVersion =>
      _texts['lockOlderVersion'] ?? _base.lockOlderVersion;

  @override
  String get lockUpdateNow => _texts['lockUpdateNow'] ?? _base.lockUpdateNow;

  @override
  String get lockAlreadyUpdated =>
      _texts['lockAlreadyUpdated'] ?? _base.lockAlreadyUpdated;

  @override
  String updateOfferTitle(String version) =>
      _fill('updateOfferTitle', {'version': version}) ??
      _base.updateOfferTitle(version);

  @override
  String get updateOfferMessage =>
      _texts['updateOfferMessage'] ?? _base.updateOfferMessage;

  @override
  String get updateOfferButton =>
      _texts['updateOfferButton'] ?? _base.updateOfferButton;

  @override
  String get commonOpen => _texts['commonOpen'] ?? _base.commonOpen;

  @override
  String get commonSave => _texts['commonSave'] ?? _base.commonSave;

  @override
  String get commonNoData => _texts['commonNoData'] ?? _base.commonNoData;

  @override
  String commonRankOf(String total) =>
      _fill('commonRankOf', {'total': total}) ?? _base.commonRankOf(total);

  @override
  String get homeGoodMorning =>
      _texts['homeGoodMorning'] ?? _base.homeGoodMorning;

  @override
  String get homeGoodAfternoon =>
      _texts['homeGoodAfternoon'] ?? _base.homeGoodAfternoon;

  @override
  String get homeGoodEvening =>
      _texts['homeGoodEvening'] ?? _base.homeGoodEvening;

  @override
  String get homeGoodNight => _texts['homeGoodNight'] ?? _base.homeGoodNight;

  @override
  String homeGreetingName(String greeting, String name) =>
      _fill('homeGreetingName', {'greeting': greeting, 'name': name}) ??
      _base.homeGreetingName(greeting, name);

  @override
  String get homeNotifications =>
      _texts['homeNotifications'] ?? _base.homeNotifications;

  @override
  String homeNotificationsUnread(int count) =>
      _fill('homeNotificationsUnread', {'count': count}) ??
      _base.homeNotificationsUnread(count);

  @override
  String get homeRaceToday => _texts['homeRaceToday'] ?? _base.homeRaceToday;

  @override
  String get homeHelp => _texts['homeHelp'] ?? _base.homeHelp;

  @override
  String get homeMaintenance =>
      _texts['homeMaintenance'] ?? _base.homeMaintenance;

  @override
  String get homeDashboards => _texts['homeDashboards'] ?? _base.homeDashboards;

  @override
  String get homeSeeAll => _texts['homeSeeAll'] ?? _base.homeSeeAll;

  @override
  String get homeRaceNotLoaded =>
      _texts['homeRaceNotLoaded'] ?? _base.homeRaceNotLoaded;

  @override
  String get homeNotRanked => _texts['homeNotRanked'] ?? _base.homeNotRanked;

  @override
  String homeLeading(String name) =>
      _fill('homeLeading', {'name': name}) ?? _base.homeLeading(name);

  @override
  String get homeYouLead => _texts['homeYouLead'] ?? _base.homeYouLead;

  @override
  String get homeNeedHelp => _texts['homeNeedHelp'] ?? _base.homeNeedHelp;

  @override
  String get homeNeedHelpBody =>
      _texts['homeNeedHelpBody'] ?? _base.homeNeedHelpBody;

  @override
  String homeNewReplies(int count) =>
      _fill('homeNewReplies', {'count': count}) ?? _base.homeNewReplies(count);

  @override
  String get homeDashboardsLive =>
      _texts['homeDashboardsLive'] ?? _base.homeDashboardsLive;

  @override
  String homeDashboardsWaiting(int count) =>
      _fill('homeDashboardsWaiting', {'count': count}) ??
      _base.homeDashboardsWaiting(count);

  @override
  String homeNextTakedown(String time) =>
      _fill('homeNextTakedown', {'time': time}) ?? _base.homeNextTakedown(time);

  @override
  String get homeHiddenUntilFinish =>
      _texts['homeHiddenUntilFinish'] ?? _base.homeHiddenUntilFinish;

  @override
  String get profileHelp => _texts['profileHelp'] ?? _base.profileHelp;

  @override
  String get profileReligion =>
      _texts['profileReligion'] ?? _base.profileReligion;

  @override
  String get profileNotSet => _texts['profileNotSet'] ?? _base.profileNotSet;

  @override
  String get profileAdzan => _texts['profileAdzan'] ?? _base.profileAdzan;

  @override
  String get profileAdzanBody =>
      _texts['profileAdzanBody'] ?? _base.profileAdzanBody;

  @override
  String get profilePhotoUpdated =>
      _texts['profilePhotoUpdated'] ?? _base.profilePhotoUpdated;

  @override
  String get profilePhotoFailed =>
      _texts['profilePhotoFailed'] ?? _base.profilePhotoFailed;

  @override
  String get profileTooManyChanges =>
      _texts['profileTooManyChanges'] ?? _base.profileTooManyChanges;

  @override
  String get profileOffline => _texts['profileOffline'] ?? _base.profileOffline;

  @override
  String get profileSignOutTitle =>
      _texts['profileSignOutTitle'] ?? _base.profileSignOutTitle;

  @override
  String get profileSignOutBody =>
      _texts['profileSignOutBody'] ?? _base.profileSignOutBody;

  @override
  String get profileViewPhoto =>
      _texts['profileViewPhoto'] ?? _base.profileViewPhoto;

  @override
  String get profileAddPhoto =>
      _texts['profileAddPhoto'] ?? _base.profileAddPhoto;

  @override
  String get profileChangePhoto =>
      _texts['profileChangePhoto'] ?? _base.profileChangePhoto;

  @override
  String get profilePhotoTitle =>
      _texts['profilePhotoTitle'] ?? _base.profilePhotoTitle;

  @override
  String get profilePhotoNotLoaded =>
      _texts['profilePhotoNotLoaded'] ?? _base.profilePhotoNotLoaded;

  @override
  String profileAsOfMonth(String month, int year) =>
      _fill('profileAsOfMonth', {'month': month, 'year': year}) ??
      _base.profileAsOfMonth(month, year);

  @override
  String profileAsOfDate(String date) =>
      _fill('profileAsOfDate', {'date': date}) ?? _base.profileAsOfDate(date);

  @override
  String get profilePortfolioNotLoaded =>
      _texts['profilePortfolioNotLoaded'] ?? _base.profilePortfolioNotLoaded;

  @override
  String profileAcquiredThrough(int year, String month) =>
      _fill('profileAcquiredThrough', {'year': year, 'month': month}) ??
      _base.profileAcquiredThrough(year, month);

  @override
  String profileBalanceAtEnd(String month) =>
      _fill('profileBalanceAtEnd', {'month': month}) ??
      _base.profileBalanceAtEnd(month);

  @override
  String profileNothingAcquired(String month) =>
      _fill('profileNothingAcquired', {'month': month}) ??
      _base.profileNothingAcquired(month);

  @override
  String profileAcquiredIn(String amount, String month) =>
      _fill('profileAcquiredIn', {'amount': amount, 'month': month}) ??
      _base.profileAcquiredIn(amount, month);

  @override
  String profileSameAs(String month) =>
      _fill('profileSameAs', {'month': month}) ?? _base.profileSameAs(month);

  @override
  String profileVersus(String change, String month) =>
      _fill('profileVersus', {'change': change, 'month': month}) ??
      _base.profileVersus(change, month);

  @override
  String profileRankIn(String role) =>
      _fill('profileRankIn', {'role': role}) ?? _base.profileRankIn(role);

  @override
  String get profileRankOverall =>
      _texts['profileRankOverall'] ?? _base.profileRankOverall;

  @override
  String profileRunningTotal(int year) =>
      _fill('profileRunningTotal', {'year': year}) ??
      _base.profileRunningTotal(year);

  @override
  String get profileMonthEnd =>
      _texts['profileMonthEnd'] ?? _base.profileMonthEnd;

  @override
  String get profileBestMonth =>
      _texts['profileBestMonth'] ?? _base.profileBestMonth;

  @override
  String get profileHighest => _texts['profileHighest'] ?? _base.profileHighest;

  @override
  String get profileNoPortfolio =>
      _texts['profileNoPortfolio'] ?? _base.profileNoPortfolio;

  @override
  String get profileNoPortfolioYet =>
      _texts['profileNoPortfolioYet'] ?? _base.profileNoPortfolioYet;

  @override
  String get profileNoSalesCode =>
      _texts['profileNoSalesCode'] ?? _base.profileNoSalesCode;

  @override
  String get profileEmail => _texts['profileEmail'] ?? _base.profileEmail;

  @override
  String get profileSalesCode =>
      _texts['profileSalesCode'] ?? _base.profileSalesCode;

  @override
  String get profileJobTitle =>
      _texts['profileJobTitle'] ?? _base.profileJobTitle;

  @override
  String get profileDivision =>
      _texts['profileDivision'] ?? _base.profileDivision;

  @override
  String get profileBranch => _texts['profileBranch'] ?? _base.profileBranch;

  @override
  String get profileArea => _texts['profileArea'] ?? _base.profileArea;

  @override
  String profileTotalOf(String category) =>
      _fill('profileTotalOf', {'category': category}) ??
      _base.profileTotalOf(category);

  @override
  String profileChartLabel(int count, String summary) =>
      _fill('profileChartLabel', {'count': count, 'summary': summary}) ??
      _base.profileChartLabel(count, summary);

  @override
  String profileChartRange(String from, String to) =>
      _fill('profileChartRange', {'from': from, 'to': to}) ??
      _base.profileChartRange(from, to);

  @override
  String get workstationTotal =>
      _texts['workstationTotal'] ?? _base.workstationTotal;

  @override
  String get workstationTapToWiden =>
      _texts['workstationTapToWiden'] ?? _base.workstationTapToWiden;

  @override
  String get workstationSwipe =>
      _texts['workstationSwipe'] ?? _base.workstationSwipe;

  @override
  String get scrollMoreLeft => _texts['scrollMoreLeft'] ?? _base.scrollMoreLeft;

  @override
  String get scrollMoreRight =>
      _texts['scrollMoreRight'] ?? _base.scrollMoreRight;

  @override
  String missedMore(int count) =>
      _fill('missedMore', {'count': count}) ?? _base.missedMore(count);

  @override
  String get religionTitle => _texts['religionTitle'] ?? _base.religionTitle;

  @override
  String get religionBody => _texts['religionBody'] ?? _base.religionBody;

  @override
  String get religionNotSaved =>
      _texts['religionNotSaved'] ?? _base.religionNotSaved;

  @override
  String get religionNotLoaded =>
      _texts['religionNotLoaded'] ?? _base.religionNotLoaded;

  @override
  String get dashOther => _texts['dashOther'] ?? _base.dashOther;

  @override
  String get dashReasonDataWrong =>
      _texts['dashReasonDataWrong'] ?? _base.dashReasonDataWrong;

  @override
  String get dashReasonNotLoading =>
      _texts['dashReasonNotLoading'] ?? _base.dashReasonNotLoading;

  @override
  String get dashReasonFilter =>
      _texts['dashReasonFilter'] ?? _base.dashReasonFilter;

  @override
  String get dashReasonOther =>
      _texts['dashReasonOther'] ?? _base.dashReasonOther;

  @override
  String get dashBubbleStart =>
      _texts['dashBubbleStart'] ?? _base.dashBubbleStart;

  @override
  String get dashBubbleKeepGoing =>
      _texts['dashBubbleKeepGoing'] ?? _base.dashBubbleKeepGoing;

  @override
  String get dashBubbleNice => _texts['dashBubbleNice'] ?? _base.dashBubbleNice;

  @override
  String get dashEveryCategory =>
      _texts['dashEveryCategory'] ?? _base.dashEveryCategory;

  @override
  String get dashLastOpened => _texts['dashLastOpened'] ?? _base.dashLastOpened;

  @override
  String dashSearchNoMatch(String query) =>
      _fill('dashSearchNoMatch', {'query': query}) ??
      _base.dashSearchNoMatch(query);

  @override
  String get dashDidYouMean => _texts['dashDidYouMean'] ?? _base.dashDidYouMean;

  @override
  String dashAllIn(String category) =>
      _fill('dashAllIn', {'category': category}) ?? _base.dashAllIn(category);

  @override
  String dashSeeAllResults(int count, String query) =>
      _fill('dashSeeAllResults', {'count': count, 'query': query}) ??
      _base.dashSeeAllResults(count, query);

  @override
  String get dashRecentlyViewed =>
      _texts['dashRecentlyViewed'] ?? _base.dashRecentlyViewed;

  @override
  String get dashCategories => _texts['dashCategories'] ?? _base.dashCategories;

  @override
  String get dashSearchHint => _texts['dashSearchHint'] ?? _base.dashSearchHint;

  @override
  String get dashSearch => _texts['dashSearch'] ?? _base.dashSearch;

  @override
  String get dashReportNotOpened =>
      _texts['dashReportNotOpened'] ?? _base.dashReportNotOpened;

  @override
  String get dashFilterFailed =>
      _texts['dashFilterFailed'] ?? _base.dashFilterFailed;

  @override
  String get dashReportSent => _texts['dashReportSent'] ?? _base.dashReportSent;

  @override
  String get dashReportProblem =>
      _texts['dashReportProblem'] ?? _base.dashReportProblem;

  @override
  String get dashFilterAll => _texts['dashFilterAll'] ?? _base.dashFilterAll;

  @override
  String dashFilterSearch(String filter) =>
      _fill('dashFilterSearch', {'filter': filter}) ??
      _base.dashFilterSearch(filter);

  @override
  String get dashHiddenUntilFinished =>
      _texts['dashHiddenUntilFinished'] ?? _base.dashHiddenUntilFinished;

  @override
  String get dashHiddenCheckFinish =>
      _texts['dashHiddenCheckFinish'] ?? _base.dashHiddenCheckFinish;

  @override
  String get dashBeingUpdated =>
      _texts['dashBeingUpdated'] ?? _base.dashBeingUpdated;

  @override
  String get dashUpdated => _texts['dashUpdated'] ?? _base.dashUpdated;

  @override
  String get dashReload => _texts['dashReload'] ?? _base.dashReload;

  @override
  String get maintFinish => _texts['maintFinish'] ?? _base.maintFinish;

  @override
  String get dashReportTooMany =>
      _texts['dashReportTooMany'] ?? _base.dashReportTooMany;

  @override
  String get dashReportFailed =>
      _texts['dashReportFailed'] ?? _base.dashReportFailed;

  @override
  String get dashReportWhat => _texts['dashReportWhat'] ?? _base.dashReportWhat;

  @override
  String get dashAddScreenshot =>
      _texts['dashAddScreenshot'] ?? _base.dashAddScreenshot;

  @override
  String get dashSending => _texts['dashSending'] ?? _base.dashSending;

  @override
  String get dashSendReport => _texts['dashSendReport'] ?? _base.dashSendReport;

  @override
  String get dashScreenshot => _texts['dashScreenshot'] ?? _base.dashScreenshot;

  @override
  String get dashScreenshotAttached =>
      _texts['dashScreenshotAttached'] ?? _base.dashScreenshotAttached;

  @override
  String get dashRemoveScreenshot =>
      _texts['dashRemoveScreenshot'] ?? _base.dashRemoveScreenshot;

  @override
  String get dashNotLoaded => _texts['dashNotLoaded'] ?? _base.dashNotLoaded;

  @override
  String dashNoResults(String query) =>
      _fill('dashNoResults', {'query': query}) ?? _base.dashNoResults(query);

  @override
  String dashResults(int count, String query) =>
      _fill('dashResults', {'count': count, 'query': query}) ??
      _base.dashResults(count, query);

  @override
  String get dashClear => _texts['dashClear'] ?? _base.dashClear;

  @override
  String dashTryHint(String hint) =>
      _fill('dashTryHint', {'hint': hint}) ?? _base.dashTryHint(hint);

  @override
  String get dashTryAnother => _texts['dashTryAnother'] ?? _base.dashTryAnother;

  @override
  String get dashShowAll => _texts['dashShowAll'] ?? _base.dashShowAll;

  @override
  String get dashLoading => _texts['dashLoading'] ?? _base.dashLoading;

  @override
  String get dashCategoriesHint =>
      _texts['dashCategoriesHint'] ?? _base.dashCategoriesHint;

  @override
  String get dashMoreCategories =>
      _texts['dashMoreCategories'] ?? _base.dashMoreCategories;

  @override
  String dashContinueTitle(String title) =>
      _fill('dashContinueTitle', {'title': title}) ??
      _base.dashContinueTitle(title);

  @override
  String get dashContinue => _texts['dashContinue'] ?? _base.dashContinue;

  @override
  String get dashEmpty => _texts['dashEmpty'] ?? _base.dashEmpty;

  @override
  String get dashEmptyBody => _texts['dashEmptyBody'] ?? _base.dashEmptyBody;

  @override
  String get dashUnavailable =>
      _texts['dashUnavailable'] ?? _base.dashUnavailable;

  @override
  String get dashUnavailableBody =>
      _texts['dashUnavailableBody'] ?? _base.dashUnavailableBody;

  @override
  String get dashPreparing => _texts['dashPreparing'] ?? _base.dashPreparing;

  @override
  String get dashBeingPrepared =>
      _texts['dashBeingPrepared'] ?? _base.dashBeingPrepared;

  @override
  String get dashCategoryEmpty =>
      _texts['dashCategoryEmpty'] ?? _base.dashCategoryEmpty;

  @override
  String get maintNotSaved => _texts['maintNotSaved'] ?? _base.maintNotSaved;

  @override
  String maintIsLive(String title) =>
      _fill('maintIsLive', {'title': title}) ?? _base.maintIsLive(title);

  @override
  String maintFinishAllTitle(int count) =>
      _fill('maintFinishAllTitle', {'count': count}) ??
      _base.maintFinishAllTitle(count);

  @override
  String get maintFinishAllBody =>
      _texts['maintFinishAllBody'] ?? _base.maintFinishAllBody;

  @override
  String get maintFinishAll => _texts['maintFinishAll'] ?? _base.maintFinishAll;

  @override
  String get maintAllLive => _texts['maintAllLive'] ?? _base.maintAllLive;

  @override
  String maintIsHidden(String title) =>
      _fill('maintIsHidden', {'title': title}) ?? _base.maintIsHidden(title);

  @override
  String get maintNoneAssigned =>
      _texts['maintNoneAssigned'] ?? _base.maintNoneAssigned;

  @override
  String maintFinishAllCount(int count) =>
      _fill('maintFinishAllCount', {'count': count}) ??
      _base.maintFinishAllCount(count);

  @override
  String get maintDailyTakedown =>
      _texts['maintDailyTakedown'] ?? _base.maintDailyTakedown;

  @override
  String maintNextTakedown(String time) =>
      _fill('maintNextTakedown', {'time': time}) ??
      _base.maintNextTakedown(time);

  @override
  String get maintHidden => _texts['maintHidden'] ?? _base.maintHidden;

  @override
  String maintHiddenSince(String time) =>
      _fill('maintHiddenSince', {'time': time}) ?? _base.maintHiddenSince(time);

  @override
  String get maintLive => _texts['maintLive'] ?? _base.maintLive;

  @override
  String get maintCheck => _texts['maintCheck'] ?? _base.maintCheck;

  @override
  String get maintTakeDown => _texts['maintTakeDown'] ?? _base.maintTakeDown;

  @override
  String maintTakeDownTitle(String title) =>
      _fill('maintTakeDownTitle', {'title': title}) ??
      _base.maintTakeDownTitle(title);

  @override
  String get maintTakeDownBody =>
      _texts['maintTakeDownBody'] ?? _base.maintTakeDownBody;

  @override
  String get maintReason => _texts['maintReason'] ?? _base.maintReason;

  @override
  String get maintReasonHint =>
      _texts['maintReasonHint'] ?? _base.maintReasonHint;

  @override
  String homeWaitingOthers(int count) =>
      _fill('homeWaitingOthers', {'count': count}) ??
      _base.homeWaitingOthers(count);

  @override
  String get homeWaitingOthersHint =>
      _texts['homeWaitingOthersHint'] ?? _base.homeWaitingOthersHint;

  @override
  String get maintReports => _texts['maintReports'] ?? _base.maintReports;

  @override
  String maintReportFrom(String name, String time) =>
      _fill('maintReportFrom', {'name': name, 'time': time}) ??
      _base.maintReportFrom(name, time);

  @override
  String get maintReportWaiting =>
      _texts['maintReportWaiting'] ?? _base.maintReportWaiting;

  @override
  String maintReportClosed(String name) =>
      _fill('maintReportClosed', {'name': name}) ??
      _base.maintReportClosed(name);

  @override
  String get chatBoxOpen => _texts['chatBoxOpen'] ?? _base.chatBoxOpen;

  @override
  String chatAnsweringAs(String name) =>
      _fill('chatAnsweringAs', {'name': name}) ?? _base.chatAnsweringAs(name);

  @override
  String get homeChatsAnswered =>
      _texts['homeChatsAnswered'] ?? _base.homeChatsAnswered;

  @override
  String homeChatsUnread(int count) =>
      _fill('homeChatsUnread', {'count': count}) ??
      _base.homeChatsUnread(count);

  @override
  String homeChatsOpen(int count) =>
      _fill('homeChatsOpen', {'count': count}) ?? _base.homeChatsOpen(count);

  @override
  String get homeNoReports => _texts['homeNoReports'] ?? _base.homeNoReports;

  @override
  String get homeReportsHelpdesk =>
      _texts['homeReportsHelpdesk'] ?? _base.homeReportsHelpdesk;

  @override
  String get maintFollowUp => _texts['maintFollowUp'] ?? _base.maintFollowUp;

  @override
  String maintFollowUpTitle(String name) =>
      _fill('maintFollowUpTitle', {'name': name}) ??
      _base.maintFollowUpTitle(name);

  @override
  String get maintFollowUpHint =>
      _texts['maintFollowUpHint'] ?? _base.maintFollowUpHint;

  @override
  String get maintFollowUpSend =>
      _texts['maintFollowUpSend'] ?? _base.maintFollowUpSend;

  @override
  String maintFollowUpSent(String name) =>
      _fill('maintFollowUpSent', {'name': name}) ??
      _base.maintFollowUpSent(name);

  @override
  String get maintFinishReport =>
      _texts['maintFinishReport'] ?? _base.maintFinishReport;

  @override
  String get maintFinishReportTitle =>
      _texts['maintFinishReportTitle'] ?? _base.maintFinishReportTitle;

  @override
  String maintFinishReportBody(String name) =>
      _fill('maintFinishReportBody', {'name': name}) ??
      _base.maintFinishReportBody(name);

  @override
  String get maintFinishNote =>
      _texts['maintFinishNote'] ?? _base.maintFinishNote;

  @override
  String get maintReplyYou => _texts['maintReplyYou'] ?? _base.maintReplyYou;

  @override
  String get maintCantOpen => _texts['maintCantOpen'] ?? _base.maintCantOpen;

  @override
  String maintReportTakenDown(String title) =>
      _fill('maintReportTakenDown', {'title': title}) ??
      _base.maintReportTakenDown(title);

  @override
  String maintCheckedWaiting(String title, String names) =>
      _fill('maintCheckedWaiting', {'title': title, 'names': names}) ??
      _base.maintCheckedWaiting(title, names);

  @override
  String maintYouChecked(String names) =>
      _fill('maintYouChecked', {'names': names}) ??
      _base.maintYouChecked(names);

  @override
  String get maintAllChecked =>
      _texts['maintAllChecked'] ?? _base.maintAllChecked;

  @override
  String get maintReportPhoto =>
      _texts['maintReportPhoto'] ?? _base.maintReportPhoto;

  @override
  String homeReportsNew(int count) =>
      _fill('homeReportsNew', {'count': count}) ?? _base.homeReportsNew(count);

  @override
  String get linkOpenTitle => _texts['linkOpenTitle'] ?? _base.linkOpenTitle;

  @override
  String get linkOpenBody => _texts['linkOpenBody'] ?? _base.linkOpenBody;

  @override
  String get linkNotOpened => _texts['linkNotOpened'] ?? _base.linkNotOpened;

  @override
  String get channelGeneral => _texts['channelGeneral'] ?? _base.channelGeneral;

  @override
  String get channelChat => _texts['channelChat'] ?? _base.channelChat;

  @override
  String get channelAdzan => _texts['channelAdzan'] ?? _base.channelAdzan;

  @override
  String get animationUnavailable =>
      _texts['animationUnavailable'] ?? _base.animationUnavailable;

  @override
  String get listNotLoaded => _texts['listNotLoaded'] ?? _base.listNotLoaded;

  @override
  String get listNoMatches => _texts['listNoMatches'] ?? _base.listNoMatches;

  @override
  String get photoTake => _texts['photoTake'] ?? _base.photoTake;

  @override
  String get photoGallery => _texts['photoGallery'] ?? _base.photoGallery;

  @override
  String get photoCameraDenied =>
      _texts['photoCameraDenied'] ?? _base.photoCameraDenied;

  @override
  String get photoLibraryDenied =>
      _texts['photoLibraryDenied'] ?? _base.photoLibraryDenied;

  @override
  String get photoWrongType => _texts['photoWrongType'] ?? _base.photoWrongType;

  @override
  String get photoTooLarge => _texts['photoTooLarge'] ?? _base.photoTooLarge;

  @override
  String get photoUnusable => _texts['photoUnusable'] ?? _base.photoUnusable;

  @override
  String get photoAdjust => _texts['photoAdjust'] ?? _base.photoAdjust;

  @override
  String get photoAdjustHint =>
      _texts['photoAdjustHint'] ?? _base.photoAdjustHint;

  @override
  String get photoUse => _texts['photoUse'] ?? _base.photoUse;

  @override
  String get photoNotOpened => _texts['photoNotOpened'] ?? _base.photoNotOpened;

  @override
  String get lockStoreNotOpened =>
      _texts['lockStoreNotOpened'] ?? _base.lockStoreNotOpened;

  @override
  String get commonLoading => _texts['commonLoading'] ?? _base.commonLoading;

  @override
  String get chatStatusWaiting =>
      _texts['chatStatusWaiting'] ?? _base.chatStatusWaiting;

  @override
  String get chatStatusActive =>
      _texts['chatStatusActive'] ?? _base.chatStatusActive;

  @override
  String get chatStatusClosed =>
      _texts['chatStatusClosed'] ?? _base.chatStatusClosed;

  @override
  String get chatSystem => _texts['chatSystem'] ?? _base.chatSystem;

  @override
  String chatLogOpened(String who) =>
      _fill('chatLogOpened', {'who': who}) ?? _base.chatLogOpened(who);

  @override
  String chatLogClaimed(String who) =>
      _fill('chatLogClaimed', {'who': who}) ?? _base.chatLogClaimed(who);

  @override
  String chatLogTransferRequested(String who, String agent) =>
      _fill('chatLogTransferRequested', {'who': who, 'agent': agent}) ??
      _base.chatLogTransferRequested(who, agent);

  @override
  String chatLogTransferAccepted(String who, String agent) =>
      _fill('chatLogTransferAccepted', {'who': who, 'agent': agent}) ??
      _base.chatLogTransferAccepted(who, agent);

  @override
  String chatLogTransferDeclined(String who) =>
      _fill('chatLogTransferDeclined', {'who': who}) ??
      _base.chatLogTransferDeclined(who);

  @override
  String chatLogTransferExpired(String agent) =>
      _fill('chatLogTransferExpired', {'agent': agent}) ??
      _base.chatLogTransferExpired(agent);

  @override
  String chatLogTransferCancelled(String agent) =>
      _fill('chatLogTransferCancelled', {'agent': agent}) ??
      _base.chatLogTransferCancelled(agent);

  @override
  String chatLogReleased(String who) =>
      _fill('chatLogReleased', {'who': who}) ?? _base.chatLogReleased(who);

  @override
  String chatLogClosed(String who) =>
      _fill('chatLogClosed', {'who': who}) ?? _base.chatLogClosed(who);

  @override
  String chatLogReopened(String who) =>
      _fill('chatLogReopened', {'who': who}) ?? _base.chatLogReopened(who);

  @override
  String chatLogReassigned(String who, String agent) =>
      _fill('chatLogReassigned', {'who': who, 'agent': agent}) ??
      _base.chatLogReassigned(who, agent);

  @override
  String get chatBoxClosed => _texts['chatBoxClosed'] ?? _base.chatBoxClosed;

  @override
  String chatError(String status) =>
      _fill('chatError', {'status': status}) ?? _base.chatError(status);

  @override
  String get chatHistory => _texts['chatHistory'] ?? _base.chatHistory;

  @override
  String get chatNoHistory => _texts['chatNoHistory'] ?? _base.chatNoHistory;

  @override
  String get chatConnecting => _texts['chatConnecting'] ?? _base.chatConnecting;

  @override
  String get chatNoneMine => _texts['chatNoneMine'] ?? _base.chatNoneMine;

  @override
  String get chatNoneClosed => _texts['chatNoneClosed'] ?? _base.chatNoneClosed;

  @override
  String get chatDoneTitle => _texts['chatDoneTitle'] ?? _base.chatDoneTitle;

  @override
  String get chatCloseTitle => _texts['chatCloseTitle'] ?? _base.chatCloseTitle;

  @override
  String get chatDoneBody => _texts['chatDoneBody'] ?? _base.chatDoneBody;

  @override
  String get chatCloseBody => _texts['chatCloseBody'] ?? _base.chatCloseBody;

  @override
  String get chatMarkDone => _texts['chatMarkDone'] ?? _base.chatMarkDone;

  @override
  String get chatClose => _texts['chatClose'] ?? _base.chatClose;

  @override
  String get chatClosed => _texts['chatClosed'] ?? _base.chatClosed;

  @override
  String get chatSendAgain => _texts['chatSendAgain'] ?? _base.chatSendAgain;

  @override
  String get chatDelete => _texts['chatDelete'] ?? _base.chatDelete;

  @override
  String get chatTitle => _texts['chatTitle'] ?? _base.chatTitle;

  @override
  String get chatFirstMessage =>
      _texts['chatFirstMessage'] ?? _base.chatFirstMessage;

  @override
  String get chatCloseMenu => _texts['chatCloseMenu'] ?? _base.chatCloseMenu;

  @override
  String chatFromHelpBot(String question) =>
      _fill('chatFromHelpBot', {'question': question}) ??
      _base.chatFromHelpBot(question);

  @override
  String get chatIsClosed => _texts['chatIsClosed'] ?? _base.chatIsClosed;

  @override
  String chatAfterHelp(String question) =>
      _fill('chatAfterHelp', {'question': question}) ??
      _base.chatAfterHelp(question);

  @override
  String get chatWriteQuestion =>
      _texts['chatWriteQuestion'] ?? _base.chatWriteQuestion;

  @override
  String get chatToday => _texts['chatToday'] ?? _base.chatToday;

  @override
  String get chatYesterday => _texts['chatYesterday'] ?? _base.chatYesterday;

  @override
  String get chatSendPhoto => _texts['chatSendPhoto'] ?? _base.chatSendPhoto;

  @override
  String get chatCaption => _texts['chatCaption'] ?? _base.chatCaption;

  @override
  String get chatSend => _texts['chatSend'] ?? _base.chatSend;

  @override
  String chatYou(String text) =>
      _fill('chatYou', {'text': text}) ?? _base.chatYou(text);

  @override
  String get chatInternalNote =>
      _texts['chatInternalNote'] ?? _base.chatInternalNote;

  @override
  String chatInternalNoteBy(String name) =>
      _fill('chatInternalNoteBy', {'name': name}) ??
      _base.chatInternalNoteBy(name);

  @override
  String get chatNotSent => _texts['chatNotSent'] ?? _base.chatNotSent;

  @override
  String chatNotSentBecause(String reason) =>
      _fill('chatNotSentBecause', {'reason': reason}) ??
      _base.chatNotSentBecause(reason);

  @override
  String get chatPhoto => _texts['chatPhoto'] ?? _base.chatPhoto;

  @override
  String get chatLoadAgain => _texts['chatLoadAgain'] ?? _base.chatLoadAgain;

  @override
  String get chatPhotoNotLoaded =>
      _texts['chatPhotoNotLoaded'] ?? _base.chatPhotoNotLoaded;

  @override
  String get chatTickSending =>
      _texts['chatTickSending'] ?? _base.chatTickSending;

  @override
  String get chatTickFailed => _texts['chatTickFailed'] ?? _base.chatTickFailed;

  @override
  String get chatTickRead => _texts['chatTickRead'] ?? _base.chatTickRead;

  @override
  String get chatTickDelivered =>
      _texts['chatTickDelivered'] ?? _base.chatTickDelivered;

  @override
  String get chatTickSent => _texts['chatTickSent'] ?? _base.chatTickSent;

  @override
  String get chatSendAPhoto => _texts['chatSendAPhoto'] ?? _base.chatSendAPhoto;

  @override
  String get chatWriteNote => _texts['chatWriteNote'] ?? _base.chatWriteNote;

  @override
  String get chatWriteMessage =>
      _texts['chatWriteMessage'] ?? _base.chatWriteMessage;

  @override
  String get chatSaveNote => _texts['chatSaveNote'] ?? _base.chatSaveNote;

  @override
  String get chatReply => _texts['chatReply'] ?? _base.chatReply;

  @override
  String get helpMainMenu => _texts['helpMainMenu'] ?? _base.helpMainMenu;

  @override
  String get helpYesThanks => _texts['helpYesThanks'] ?? _base.helpYesThanks;

  @override
  String get helpNo => _texts['helpNo'] ?? _base.helpNo;

  @override
  String get helpAnotherQuestion =>
      _texts['helpAnotherQuestion'] ?? _base.helpAnotherQuestion;

  @override
  String get helpTheCallCenter =>
      _texts['helpTheCallCenter'] ?? _base.helpTheCallCenter;

  @override
  String get helpSearch => _texts['helpSearch'] ?? _base.helpSearch;

  @override
  String get helpTypeQuestion =>
      _texts['helpTypeQuestion'] ?? _base.helpTypeQuestion;

  @override
  String get helpBackToAnswers =>
      _texts['helpBackToAnswers'] ?? _base.helpBackToAnswers;

  @override
  String helpWriteTo(String desk) =>
      _fill('helpWriteTo', {'desk': desk}) ?? _base.helpWriteTo(desk);

  @override
  String get helpDone => _texts['helpDone'] ?? _base.helpDone;

  @override
  String get helpOtherTopic => _texts['helpOtherTopic'] ?? _base.helpOtherTopic;

  @override
  String helpEscalate(String desk) =>
      _fill('helpEscalate', {'desk': desk}) ?? _base.helpEscalate(desk);

  @override
  String get helpGlad => _texts['helpGlad'] ?? _base.helpGlad;

  @override
  String get helpDidItAnswer =>
      _texts['helpDidItAnswer'] ?? _base.helpDidItAnswer;

  @override
  String get helpMightBe => _texts['helpMightBe'] ?? _base.helpMightBe;

  @override
  String get helpAnswersAgain =>
      _texts['helpAnswersAgain'] ?? _base.helpAnswersAgain;

  @override
  String get helpNotFound => _texts['helpNotFound'] ?? _base.helpNotFound;

  @override
  String helpCommonQuestions(String topic) =>
      _fill('helpCommonQuestions', {'topic': topic}) ??
      _base.helpCommonQuestions(topic);

  @override
  String helpGreeting(String name) =>
      _fill('helpGreeting', {'name': name}) ?? _base.helpGreeting(name);

  @override
  String helpNoTopics(String name) =>
      _fill('helpNoTopics', {'name': name}) ?? _base.helpNoTopics(name);

  @override
  String get helpWhatElse => _texts['helpWhatElse'] ?? _base.helpWhatElse;

  @override
  String get helpThere => _texts['helpThere'] ?? _base.helpThere;

  @override
  String get helpNotLoaded => _texts['helpNotLoaded'] ?? _base.helpNotLoaded;

  @override
  String get helpYourChats => _texts['helpYourChats'] ?? _base.helpYourChats;

  @override
  String get helpIntro => _texts['helpIntro'] ?? _base.helpIntro;

  @override
  String get helpStartOver => _texts['helpStartOver'] ?? _base.helpStartOver;

  @override
  String get helpBotName => _texts['helpBotName'] ?? _base.helpBotName;

  @override
  String get helpTyping => _texts['helpTyping'] ?? _base.helpTyping;

  @override
  String get raceScopeMyRole =>
      _texts['raceScopeMyRole'] ?? _base.raceScopeMyRole;

  @override
  String get raceScopeTopPerson =>
      _texts['raceScopeTopPerson'] ?? _base.raceScopeTopPerson;

  @override
  String get raceMetricPosition =>
      _texts['raceMetricPosition'] ?? _base.raceMetricPosition;

  @override
  String get raceMetricAcquisition =>
      _texts['raceMetricAcquisition'] ?? _base.raceMetricAcquisition;

  @override
  String get raceMetricAverageBalance =>
      _texts['raceMetricAverageBalance'] ?? _base.raceMetricAverageBalance;

  @override
  String get raceMetricReward =>
      _texts['raceMetricReward'] ?? _base.raceMetricReward;

  @override
  String get raceYouToday => _texts['raceYouToday'] ?? _base.raceYouToday;

  @override
  String get raceYouTodayAll =>
      _texts['raceYouTodayAll'] ?? _base.raceYouTodayAll;

  @override
  String get raceYouSeason => _texts['raceYouSeason'] ?? _base.raceYouSeason;

  @override
  String get raceYouSeasonAll =>
      _texts['raceYouSeasonAll'] ?? _base.raceYouSeasonAll;

  @override
  String get raceToday => _texts['raceToday'] ?? _base.raceToday;

  @override
  String get raceTopChampions =>
      _texts['raceTopChampions'] ?? _base.raceTopChampions;

  @override
  String raceUpdated(String date, String time) =>
      _fill('raceUpdated', {'date': date, 'time': time}) ??
      _base.raceUpdated(date, time);

  @override
  String get raceNotRanked => _texts['raceNotRanked'] ?? _base.raceNotRanked;

  @override
  String raceRankOf(int rank, String total) =>
      _fill('raceRankOf', {'rank': rank, 'total': total}) ??
      _base.raceRankOf(rank, total);

  @override
  String get raceYou => _texts['raceYou'] ?? _base.raceYou;

  @override
  String raceLeadsBy(String name, String amount) =>
      _fill('raceLeadsBy', {'name': name, 'amount': amount}) ??
      _base.raceLeadsBy(name, amount);

  @override
  String raceMonthlyTrend(String metric) =>
      _fill('raceMonthlyTrend', {'metric': metric}) ??
      _base.raceMonthlyTrend(metric);

  @override
  String raceTop3AndYou(String unit) =>
      _fill('raceTop3AndYou', {'unit': unit}) ?? _base.raceTop3AndYou(unit);

  @override
  String get raceUnitTrillion =>
      _texts['raceUnitTrillion'] ?? _base.raceUnitTrillion;

  @override
  String get raceUnitBillion =>
      _texts['raceUnitBillion'] ?? _base.raceUnitBillion;

  @override
  String get raceUnitMillion =>
      _texts['raceUnitMillion'] ?? _base.raceUnitMillion;

  @override
  String get raceUnitThousand =>
      _texts['raceUnitThousand'] ?? _base.raceUnitThousand;

  @override
  String get raceUnitRupiah => _texts['raceUnitRupiah'] ?? _base.raceUnitRupiah;

  @override
  String get raceNotLoaded => _texts['raceNotLoaded'] ?? _base.raceNotLoaded;

  @override
  String racePlaceNotOpened(String name) =>
      _fill('racePlaceNotOpened', {'name': name}) ??
      _base.racePlaceNotOpened(name);

  @override
  String get raceSeeRanking => _texts['raceSeeRanking'] ?? _base.raceSeeRanking;

  @override
  String get raceBackToTop => _texts['raceBackToTop'] ?? _base.raceBackToTop;

  @override
  String get raceNoData => _texts['raceNoData'] ?? _base.raceNoData;

  @override
  String get racePodium => _texts['racePodium'] ?? _base.racePodium;

  @override
  String raceSeason(int year) =>
      _fill('raceSeason', {'year': year}) ?? _base.raceSeason(year);

  @override
  String racePeople(String scope, int count) =>
      _fill('racePeople', {'scope': scope, 'count': count}) ??
      _base.racePeople(scope, count);

  @override
  String get raceRankBy => _texts['raceRankBy'] ?? _base.raceRankBy;

  @override
  String get raceFindSales => _texts['raceFindSales'] ?? _base.raceFindSales;

  @override
  String get raceIntroLabel => _texts['raceIntroLabel'] ?? _base.raceIntroLabel;

  @override
  String get raceTapToSkip => _texts['raceTapToSkip'] ?? _base.raceTapToSkip;

  @override
  String get raceSearchHint => _texts['raceSearchHint'] ?? _base.raceSearchHint;

  @override
  String get raceSearchFailed =>
      _texts['raceSearchFailed'] ?? _base.raceSearchFailed;

  @override
  String get raceSearchPrompt =>
      _texts['raceSearchPrompt'] ?? _base.raceSearchPrompt;

  @override
  String get raceSearchNone => _texts['raceSearchNone'] ?? _base.raceSearchNone;

  @override
  String raceYouName(String name) =>
      _fill('raceYouName', {'name': name}) ?? _base.raceYouName(name);

  @override
  String get prayerImsak => _texts['prayerImsak'] ?? _base.prayerImsak;

  @override
  String get prayerFajr => _texts['prayerFajr'] ?? _base.prayerFajr;

  @override
  String get prayerSunrise => _texts['prayerSunrise'] ?? _base.prayerSunrise;

  @override
  String get prayerDhuha => _texts['prayerDhuha'] ?? _base.prayerDhuha;

  @override
  String get prayerDhuhr => _texts['prayerDhuhr'] ?? _base.prayerDhuhr;

  @override
  String get prayerAsr => _texts['prayerAsr'] ?? _base.prayerAsr;

  @override
  String get prayerMaghrib => _texts['prayerMaghrib'] ?? _base.prayerMaghrib;

  @override
  String get prayerIsha => _texts['prayerIsha'] ?? _base.prayerIsha;

  @override
  String prayerItsTime(String prayer, String city) =>
      _fill('prayerItsTime', {'prayer': prayer, 'city': city}) ??
      _base.prayerItsTime(prayer, city);

  @override
  String get prayerTimesLabel =>
      _texts['prayerTimesLabel'] ?? _base.prayerTimesLabel;

  @override
  String get prayerNextLabel =>
      _texts['prayerNextLabel'] ?? _base.prayerNextLabel;

  @override
  String get prayerNow => _texts['prayerNow'] ?? _base.prayerNow;

  @override
  String prayerInHours(int h, int m) =>
      _fill('prayerInHours', {'h': h, 'm': m}) ?? _base.prayerInHours(h, m);

  @override
  String prayerInMinutes(int m) =>
      _fill('prayerInMinutes', {'m': m}) ?? _base.prayerInMinutes(m);

  @override
  String prayerInSeconds(int m, String s) =>
      _fill('prayerInSeconds', {'m': m, 's': s}) ?? _base.prayerInSeconds(m, s);

  @override
  String get prayerFindingLocation =>
      _texts['prayerFindingLocation'] ?? _base.prayerFindingLocation;

  @override
  String get prayerTapChooseCity =>
      _texts['prayerTapChooseCity'] ?? _base.prayerTapChooseCity;

  @override
  String get prayerLoading => _texts['prayerLoading'] ?? _base.prayerLoading;

  @override
  String get prayerNotLoaded =>
      _texts['prayerNotLoaded'] ?? _base.prayerNotLoaded;

  @override
  String get prayerChooseYourCity =>
      _texts['prayerChooseYourCity'] ?? _base.prayerChooseYourCity;

  @override
  String get prayerSearchCity =>
      _texts['prayerSearchCity'] ?? _base.prayerSearchCity;

  @override
  String get prayerChooseCity =>
      _texts['prayerChooseCity'] ?? _base.prayerChooseCity;

  @override
  String prayerSemantics(String location, String next, String countdown) =>
      _fill('prayerSemantics', {
        'location': location,
        'next': next,
        'countdown': countdown,
      }) ??
      _base.prayerSemantics(location, next, countdown);

  @override
  String get prayerYourLocation =>
      _texts['prayerYourLocation'] ?? _base.prayerYourLocation;

  @override
  String get prayerSourceTitle =>
      _texts['prayerSourceTitle'] ?? _base.prayerSourceTitle;

  @override
  String get prayerSourceKemenag =>
      _texts['prayerSourceKemenag'] ?? _base.prayerSourceKemenag;

  @override
  String prayerSourceKemenagBody(String city) =>
      _fill('prayerSourceKemenagBody', {'city': city}) ??
      _base.prayerSourceKemenagBody(city);

  @override
  String prayerSourceManualBody(String city) =>
      _fill('prayerSourceManualBody', {'city': city}) ??
      _base.prayerSourceManualBody(city);

  @override
  String get prayerSourceCalculated =>
      _texts['prayerSourceCalculated'] ?? _base.prayerSourceCalculated;

  @override
  String prayerSourceCalculatedBody(String place) =>
      _fill('prayerSourceCalculatedBody', {'place': place}) ??
      _base.prayerSourceCalculatedBody(place);

  @override
  String get prayerChangeCity =>
      _texts['prayerChangeCity'] ?? _base.prayerChangeCity;

  @override
  String get prayerChooseKemenagCity =>
      _texts['prayerChooseKemenagCity'] ?? _base.prayerChooseKemenagCity;

  @override
  String get prayerFollowLocation =>
      _texts['prayerFollowLocation'] ?? _base.prayerFollowLocation;

  @override
  String get prayerLocationUnavailable =>
      _texts['prayerLocationUnavailable'] ?? _base.prayerLocationUnavailable;

  @override
  String get inboxNotLoaded => _texts['inboxNotLoaded'] ?? _base.inboxNotLoaded;

  @override
  String get inboxMarkAllRead =>
      _texts['inboxMarkAllRead'] ?? _base.inboxMarkAllRead;

  @override
  String get inboxEmpty => _texts['inboxEmpty'] ?? _base.inboxEmpty;

  @override
  String get loginRamadan => _texts['loginRamadan'] ?? _base.loginRamadan;

  @override
  String get loginRamadanMessage =>
      _texts['loginRamadanMessage'] ?? _base.loginRamadanMessage;

  @override
  String get loginNyepi => _texts['loginNyepi'] ?? _base.loginNyepi;

  @override
  String loginNyepiMessage(int year) =>
      _fill('loginNyepiMessage', {'year': year}) ??
      _base.loginNyepiMessage(year);

  @override
  String get loginImlek => _texts['loginImlek'] ?? _base.loginImlek;

  @override
  String get loginImlekMessage =>
      _texts['loginImlekMessage'] ?? _base.loginImlekMessage;

  @override
  String get loginImlekLabel =>
      _texts['loginImlekLabel'] ?? _base.loginImlekLabel;

  @override
  String loginChineseYear(String animal, String element) =>
      _fill('loginChineseYear', {'animal': animal, 'element': element}) ??
      _base.loginChineseYear(animal, element);

  @override
  String get zodiacRat => _texts['zodiacRat'] ?? _base.zodiacRat;

  @override
  String get zodiacOx => _texts['zodiacOx'] ?? _base.zodiacOx;

  @override
  String get zodiacTiger => _texts['zodiacTiger'] ?? _base.zodiacTiger;

  @override
  String get zodiacRabbit => _texts['zodiacRabbit'] ?? _base.zodiacRabbit;

  @override
  String get zodiacDragon => _texts['zodiacDragon'] ?? _base.zodiacDragon;

  @override
  String get zodiacSnake => _texts['zodiacSnake'] ?? _base.zodiacSnake;

  @override
  String get zodiacHorse => _texts['zodiacHorse'] ?? _base.zodiacHorse;

  @override
  String get zodiacGoat => _texts['zodiacGoat'] ?? _base.zodiacGoat;

  @override
  String get zodiacMonkey => _texts['zodiacMonkey'] ?? _base.zodiacMonkey;

  @override
  String get zodiacRooster => _texts['zodiacRooster'] ?? _base.zodiacRooster;

  @override
  String get zodiacDog => _texts['zodiacDog'] ?? _base.zodiacDog;

  @override
  String get zodiacPig => _texts['zodiacPig'] ?? _base.zodiacPig;

  @override
  String get elementWood => _texts['elementWood'] ?? _base.elementWood;

  @override
  String get elementFire => _texts['elementFire'] ?? _base.elementFire;

  @override
  String get elementEarth => _texts['elementEarth'] ?? _base.elementEarth;

  @override
  String get elementMetal => _texts['elementMetal'] ?? _base.elementMetal;

  @override
  String get elementWater => _texts['elementWater'] ?? _base.elementWater;

  @override
  String get rupiahThousand => _texts['rupiahThousand'] ?? _base.rupiahThousand;

  @override
  String get rupiahMillion => _texts['rupiahMillion'] ?? _base.rupiahMillion;

  @override
  String get rupiahBillion => _texts['rupiahBillion'] ?? _base.rupiahBillion;

  @override
  String get rupiahTrillion => _texts['rupiahTrillion'] ?? _base.rupiahTrillion;

  @override
  String get decimalSeparator =>
      _texts['decimalSeparator'] ?? _base.decimalSeparator;

  @override
  String get profileTutorial =>
      _texts['profileTutorial'] ?? _base.profileTutorial;

  @override
  String get profileArrangeHome =>
      _texts['profileArrangeHome'] ?? _base.profileArrangeHome;

  @override
  String get homePartsHint => _texts['homePartsHint'] ?? _base.homePartsHint;

  @override
  String get homePartsPrayer =>
      _texts['homePartsPrayer'] ?? _base.homePartsPrayer;

  @override
  String get homePartsCampaigns =>
      _texts['homePartsCampaigns'] ?? _base.homePartsCampaigns;

  @override
  String get homePartsReset => _texts['homePartsReset'] ?? _base.homePartsReset;

  @override
  String get homePartsSaveFailed =>
      _texts['homePartsSaveFailed'] ?? _base.homePartsSaveFailed;

  @override
  String homePartsDrag(String part) =>
      _fill('homePartsDrag', {'part': part}) ?? _base.homePartsDrag(part);

  @override
  String get tutorialSkip => _texts['tutorialSkip'] ?? _base.tutorialSkip;

  @override
  String get tutorialNext => _texts['tutorialNext'] ?? _base.tutorialNext;

  @override
  String get tutorialDone => _texts['tutorialDone'] ?? _base.tutorialDone;

  @override
  String tutorialStep(int step, int total) =>
      _fill('tutorialStep', {'step': step, 'total': total}) ??
      _base.tutorialStep(step, total);

  @override
  String get tutorialPrayerTitle =>
      _texts['tutorialPrayerTitle'] ?? _base.tutorialPrayerTitle;

  @override
  String get tutorialPrayerBody =>
      _texts['tutorialPrayerBody'] ?? _base.tutorialPrayerBody;

  @override
  String get tutorialPrayerAdzan =>
      _texts['tutorialPrayerAdzan'] ?? _base.tutorialPrayerAdzan;

  @override
  String get tutorialRaceTitle =>
      _texts['tutorialRaceTitle'] ?? _base.tutorialRaceTitle;

  @override
  String get tutorialRaceBody =>
      _texts['tutorialRaceBody'] ?? _base.tutorialRaceBody;

  @override
  String get tutorialHelpTitle =>
      _texts['tutorialHelpTitle'] ?? _base.tutorialHelpTitle;

  @override
  String get tutorialHelpBody =>
      _texts['tutorialHelpBody'] ?? _base.tutorialHelpBody;

  @override
  String get privacyTitle => _texts['privacyTitle'] ?? _base.privacyTitle;

  @override
  String privacyUpdated(String date) =>
      _fill('privacyUpdated', {'date': date}) ?? _base.privacyUpdated(date);

  @override
  String get privacyNotLoaded =>
      _texts['privacyNotLoaded'] ?? _base.privacyNotLoaded;

  @override
  String get tutorialChooseBody =>
      _texts['tutorialChooseBody'] ?? _base.tutorialChooseBody;

  @override
  String get tutorialFromStart =>
      _texts['tutorialFromStart'] ?? _base.tutorialFromStart;

  @override
  String get tutorialFromStartBody =>
      _texts['tutorialFromStartBody'] ?? _base.tutorialFromStartBody;

  @override
  String get tutorialHomeBody =>
      _texts['tutorialHomeBody'] ?? _base.tutorialHomeBody;

  @override
  String get tutorialRaceSectionBody =>
      _texts['tutorialRaceSectionBody'] ?? _base.tutorialRaceSectionBody;

  @override
  String get tutorialProfileSectionBody =>
      _texts['tutorialProfileSectionBody'] ?? _base.tutorialProfileSectionBody;

  @override
  String get tutorialRaceControlsTitle =>
      _texts['tutorialRaceControlsTitle'] ?? _base.tutorialRaceControlsTitle;

  @override
  String get tutorialRaceControlsBody =>
      _texts['tutorialRaceControlsBody'] ?? _base.tutorialRaceControlsBody;

  @override
  String get tutorialRacePodiumTitle =>
      _texts['tutorialRacePodiumTitle'] ?? _base.tutorialRacePodiumTitle;

  @override
  String get tutorialRacePodiumBody =>
      _texts['tutorialRacePodiumBody'] ?? _base.tutorialRacePodiumBody;

  @override
  String get tutorialRaceSearchTitle =>
      _texts['tutorialRaceSearchTitle'] ?? _base.tutorialRaceSearchTitle;

  @override
  String get tutorialRaceSearchBody =>
      _texts['tutorialRaceSearchBody'] ?? _base.tutorialRaceSearchBody;

  @override
  String get tutorialProfileCardTitle =>
      _texts['tutorialProfileCardTitle'] ?? _base.tutorialProfileCardTitle;

  @override
  String get tutorialProfileCardBody =>
      _texts['tutorialProfileCardBody'] ?? _base.tutorialProfileCardBody;

  @override
  String get tutorialWorkstationTitle =>
      _texts['tutorialWorkstationTitle'] ?? _base.tutorialWorkstationTitle;

  @override
  String get tutorialWorkstationBody =>
      _texts['tutorialWorkstationBody'] ?? _base.tutorialWorkstationBody;

  @override
  String get tutorialSettingsTitle =>
      _texts['tutorialSettingsTitle'] ?? _base.tutorialSettingsTitle;

  @override
  String get tutorialSettingsBody =>
      _texts['tutorialSettingsBody'] ?? _base.tutorialSettingsBody;
}
