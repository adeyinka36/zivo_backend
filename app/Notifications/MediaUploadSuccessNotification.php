<?php

namespace App\Notifications;

use App\Models\Media;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class MediaUploadSuccessNotification extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(
        private readonly Media $media
    ) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via($notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail($notifiable): MailMessage
    {
        $mediaDescription = $this->media->description ?: 'Your media';

        return (new MailMessage)
            ->subject('🎉 Your Media Upload is Live!')
            ->greeting('Hello ' . $notifiable->name . ',')
            ->line('Great news! Your media has been successfully uploaded and is now live on ZI-VO.')
            ->line('**Media Details:**')
            ->line('• **Title:** ' . $mediaDescription)
            ->line('• **People:** ' . number_format((int) $this->media->audience_size))
            ->line('Your media is now available for viewers to watch and engage with.')
            ->line('**Next Steps:**')
            ->line('To track your upload and view its performance, please refresh the profile page and check the "My Uploads" section. You\'ll be able to see all your uploaded media and monitor their progress there.')
            ->line('Thank you for sharing your content with the ZI-VO community.')
            ->salutation('Best regards, The ZI-VO Team');
    }
}
