# Jobs and events

Use [`docs/flows`](../docs/flows/README.md), especially [Assignment and cleanup](../docs/flows/12-assignment-rounds-and-cleanup.md) and [Create a campaign](../docs/flows/09-create-a-campaign.md). The schedule is `routes/console.php`.

Campaign upkeep is `MaintainCampaignsJob` every 15 minutes. `AssignMediaToUsersJob` is the only job that creates assignments, and it runs once per campaign. A finished watch queues `MarkMediaWatchedJob`, which inserts one watch row when the user is assigned. Finished media is removed by `DeleteCompletedCampaignsJob` every 12 hours.
