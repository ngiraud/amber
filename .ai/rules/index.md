# Project Rules Index

Before planning or editing, check every row for a glob matching the file's path and read every matching rule file. A file may match multiple rows.

| Applies to | Rule file |
| --- | --- |
| app/Services/ActivitySources/**, app/Data/ActivitySourceConfigs/**, app/Enums/ActivityEventSourceType.php, app/Settings/ActivitySourceSettings.php, app/Console/Commands/stubs/** | .ai/rules/activity-sources.md |
| resources/js/**, resources/css/**, lang/** | .ai/rules/frontend.md |
| app/Http/**, app/ViewModels/**, routes/** | .ai/rules/http.md |
| app/Models/**, database/** | .ai/rules/models.md |
| app/Providers/NativeAppServiceProvider.php, app/Services/*.php, app/Listeners/**, app/Events/Native/**, config/nativephp.php, resources/js/composables/useNative*.ts, .github/workflows/publish.yml | .ai/rules/native.md |
| tests/**, database/factories/** | .ai/rules/testing.md |
| app/Actions/Session/**, app/Actions/Activity/**, app/Actions/ActivityReport/**, app/Data/**, app/Support/**, app/ViewModels/**, app/Console/**, app/Http/Requests/**, routes/console.php | .ai/rules/time.md |
