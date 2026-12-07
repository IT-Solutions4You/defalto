<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o.
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

/** Adapt resolved template recipients to the existing composer data contract. */
class ITS4YouEmails_TemplateRecipient_Model
{
    public static function getInstance(): self
    {
        return new self();
    }

    public function getComposerData(array $recordRecipients, array $data): array
    {
        $data['senders'] = [];

        foreach ($recordRecipients as $recordRecipientsData) {
            $sourceId = $recordRecipientsData['record_id'];
            $seen = [];

            foreach (array_keys($data['info']['to'][$sourceId] ?? []) as $key) {
                $seen[strtolower(explode('|', $key)[1] ?? '')] = true;
            }

            $resolved = $recordRecipientsData['addresses'];

            foreach (['cc', 'bcc'] as $type) {
                foreach ($resolved[$type] ?? [] as $normalized => $recipient) {
                    $address = $recipient['address'];
                    $key = '0|' . $address . '|';
                    $existingKey = null;

                    foreach (array_keys($data['info'][$type][$sourceId] ?? []) as $candidateKey) {
                        if (strtolower(explode('|', $candidateKey)[1] ?? '') === $normalized) {
                            $existingKey = $candidateKey;
                            $key = $existingKey;
                            break;
                        }
                    }

                    $isSuppressed = isset($seen[$normalized]) || null !== $existingKey;

                    if (!$isSuppressed) {
                        $data['emails'][$type][$sourceId][] = ['id' => 0, 'name' => $address, 'emailid' => $address, 'module' => ''];
                        $data['labels'][$type][$sourceId][$key] = $address;
                        $data['info'][$type][$sourceId][$key] = [$address];
                        $data['names'][$type][$sourceId][$key] = [['id' => $key, 'recordid' => 0, 'sid' => $sourceId, 'label' => $address, 'value' => $address, 'module' => '']];
                    }

                    $seen[$normalized] = true;

                    if ($recipient['sender']) {
                        $data['senders'][] = [
                            'type' => $type, 'sid' => $sourceId, 'key' => $key,
                            'owns' => !$isSuppressed && !$recipient['fixed'],
                            'present' => isset($data['info'][$type][$sourceId][$key]),
                        ];
                    }
                }
            }
        }

        return $data;
    }
}
