# Jobs and events

Use [`docs/flows`](../docs/flows/README.md), especially [Assignment, rounds, and cleanup](../docs/flows/12-assignment-rounds-and-cleanup.md) and [Create a campaign](../docs/flows/09-create-a-campaign.md). The schedule is `routes/console.php`.

Campaign upkeep is `MaintainCampaignsJob` every 15 minutes. `AssignMediaToUsersJob` is the only job that creates assignments. A finished watch queues `MarkMediaWatchedJob`, which inserts one watch row when the user is currently assigned. Round completion is `ProcessRoundCompletionJob`, queued from the 10th watch and as a backup from maintenance. Finished media is removed by `DeleteCompletedCampaignsJob` every 12 hours.
