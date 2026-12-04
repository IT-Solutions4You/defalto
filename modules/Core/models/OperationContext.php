<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

/**
 * Context of one operation call: the channel (kind of client), the CRM user the operation runs as,
 * the language of the response and the record scope that limits the data.
 *
 * A signed-in portal context must always have a record scope; getInstance() refuses to build one without it,
 * so a portal operation can never run with plain CRM permissions of the technical user.
 */
class Core_OperationContext_Model
{
    protected string $channel;
    protected ?Users $user;
    protected string $language;
    protected ?Core_RecordScope_Model $recordScope;
    protected array $clientInfo = [];
    protected array $uploadedFiles = [];
    protected array $responseMeta = [];
    protected array $errorDetails = [];
    protected ?array $responseFile = null;
    protected array $afterResponseTasks = [];

    /**
     * Builds the context of one call.
     *
     * @param string                      $channel     Core_Operation_Model::CHANNEL_* constant
     * @param Users|null                  $user        Run-as CRM user, null before sign-in
     * @param string                      $language    Language prefix of the response, e.g. sk_sk
     * @param Core_RecordScope_Model|null $recordScope Limit of records, required for a signed-in portal call
     * @return self
     * @throws Exception INTERNAL for an unknown channel or a signed-in portal context without a record scope
     */
    public static function getInstance(string $channel, ?Users $user, string $language, ?Core_RecordScope_Model $recordScope = null): self
    {
        if (!in_array($channel, [Core_Operation_Model::CHANNEL_PORTAL, Core_Operation_Model::CHANNEL_USER], true)) {
            throw new Exception('Unknown operation channel: ' . $channel, Core_OperationError_Helper::INTERNAL);
        }

        if ($channel === Core_Operation_Model::CHANNEL_PORTAL && $user !== null && $recordScope === null) {
            throw new Exception('A portal operation context requires a record scope', Core_OperationError_Helper::INTERNAL);
        }

        $instance = new self();
        $instance->channel = $channel;
        $instance->user = $user;
        $instance->language = $language;
        $instance->recordScope = $recordScope;

        return $instance;
    }

    /**
     * Returns the channel of the call.
     *
     * @return string Core_Operation_Model::CHANNEL_* constant
     */
    public function getChannel(): string
    {
        return $this->channel;
    }

    /**
     * Tells whether the call comes from the customer portal channel.
     *
     * @return bool True for the portal channel
     */
    public function isPortal(): bool
    {
        return $this->channel === Core_Operation_Model::CHANNEL_PORTAL;
    }

    /**
     * Tells whether the context has a signed-in run-as user.
     *
     * @return bool True after sign-in
     */
    public function hasUser(): bool
    {
        return $this->user !== null;
    }

    /**
     * Returns the CRM user the operation runs as.
     *
     * @return Users Run-as user
     * @throws Exception AUTH_REQUIRED before sign-in
     */
    public function getUser(): Users
    {
        if ($this->user === null) {
            throw new Exception('Authentication required', Core_OperationError_Helper::AUTH_REQUIRED);
        }

        return $this->user;
    }

    /**
     * Returns the language prefix of the response.
     *
     * @return string Language prefix, e.g. en_us
     */
    public function getLanguage(): string
    {
        return $this->language;
    }

    /**
     * Returns the record scope, or null when only CRM permissions apply.
     *
     * @return Core_RecordScope_Model|null Record scope
     */
    public function getRecordScope(): ?Core_RecordScope_Model
    {
        return $this->recordScope;
    }

    /**
     * Stores information about the client, e.g. the IP address or the portal contact id.
     *
     * @param string $key   Information name
     * @param mixed  $value Information value
     * @return self
     */
    public function setClientInfo(string $key, mixed $value): self
    {
        $this->clientInfo[$key] = $value;

        return $this;
    }

    /**
     * Returns information about the client stored by the entry point.
     *
     * @param string $key Information name
     * @return mixed Value, or null when it is not set
     */
    public function getClientInfo(string $key): mixed
    {
        return $this->clientInfo[$key] ?? null;
    }

    /**
     * Stores the files uploaded with the call. The entry point reads them from the request; operations never do.
     *
     * @param array $uploadedFiles List of uploaded files [['name', 'type', 'tmp_name', 'error', 'size'], ...]
     * @return self
     */
    public function setUploadedFiles(array $uploadedFiles): self
    {
        $this->uploadedFiles = array_values($uploadedFiles);

        return $this;
    }

    /**
     * Returns the files uploaded with the call.
     *
     * @return array List of uploaded files [['name', 'type', 'tmp_name', 'error', 'size'], ...]
     */
    public function getUploadedFiles(): array
    {
        return $this->uploadedFiles;
    }

    /**
     * Stores information about the result that is not part of it, e.g. paging (page, limit, total).
     * The entry point sends it next to the result.
     *
     * @param array $responseMeta Meta information, e.g. ['page' => 1, 'limit' => 20, 'total' => 57]
     * @return self
     */
    public function setResponseMeta(array $responseMeta): self
    {
        $this->responseMeta = $responseMeta;

        return $this;
    }

    /**
     * Returns the meta information of the result.
     *
     * @return array Meta information, empty when there is none
     */
    public function getResponseMeta(): array
    {
        return $this->responseMeta;
    }

    /**
     * Stores details of the error an operation is about to throw, e.g. ['fields' => [field => message]] of a form.
     * Exceptions carry only a message and a code, so the entry point reads the details from the context.
     *
     * @param array $errorDetails Error details
     * @return self
     */
    public function setErrorDetails(array $errorDetails): self
    {
        $this->errorDetails = $errorDetails;

        return $this;
    }

    /**
     * Returns the details of the error thrown by the operation.
     *
     * @return array Error details, empty when there are none
     */
    public function getErrorDetails(): array
    {
        return $this->errorDetails;
    }

    /**
     * Makes the response of the call a file instead of the JSON result, e.g. a document download or a PDF.
     * Give either the content or the path of an existing file.
     *
     * @param string      $name    File name for the client
     * @param string      $type    Media type, e.g. application/pdf
     * @param string|null $content File content, or null when the path is given
     * @param string|null $path    Path of the file to send, or null when the content is given
     * @return self
     */
    public function setResponseFile(string $name, string $type, ?string $content = null, ?string $path = null): self
    {
        $this->responseFile = ['name' => $name, 'type' => $type, 'content' => $content, 'path' => $path];

        return $this;
    }

    /**
     * Returns the file the call answers with.
     *
     * @return array|null ['name', 'type', 'content', 'path'], or null for a JSON response
     */
    public function getResponseFile(): ?array
    {
        return $this->responseFile;
    }

    /**
     * Adds work that runs only after the response was sent to the client, e.g. an e-mail whose delivery time must
     * not show in the response time (it would reveal whether a portal account exists). The entry point runs the
     * tasks of a successful call; a failed call drops them.
     *
     * @param Closure $task Work without parameters
     * @return self
     */
    public function addAfterResponseTask(Closure $task): self
    {
        $this->afterResponseTasks[] = $task;

        return $this;
    }

    /**
     * Returns the work to run after the response was sent.
     *
     * @return array List of Closure
     */
    public function getAfterResponseTasks(): array
    {
        return $this->afterResponseTasks;
    }

    /**
     * Makes the run-as user the current CRM user with the response language, so record models,
     * permission checks and translations work as for this user. Call it once per request before
     * the operation runs.
     *
     * @return void
     */
    public function activate(): void
    {
        global $current_user;

        if ($this->user === null) {
            return;
        }

        $this->user->language = $this->language;
        $this->user->column_fields['language'] = $this->language;
        $current_user = $this->user;
        vglobal('current_user', $this->user);
    }
}
